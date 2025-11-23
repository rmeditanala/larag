<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\ClaudeApiService;
use App\Services\RAGService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ChatController extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function __construct(
        private ClaudeApiService $claudeService,
        private RAGService $ragService
    )
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Display the chat interface
     */
    public function index()
    {
        $conversations = Conversation::forUser(Auth::id())
            ->active()
            ->with('lastMessage')
            ->orderBy('updated_at', 'desc')
            ->get();

        return Inertia::render('Chat/Test', [
            'conversations' => $conversations,
        ]);
    }

    /**
     * Show form to create a new conversation
     */
    public function create()
    {
        return Inertia::render('Chat/Create');
    }

    /**
     * Display a specific conversation
     */
    public function show(Conversation $conversation)
    {
        if ($conversation->user_id !== Auth::id()) {
            abort(403);
        }

        $conversation->load('messages');

        return Inertia::render('Chat/Show', [
            'conversation' => $conversation,
            'messages' => $conversation->messages,
        ]);
    }

    /**
     * Create a new conversation
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'initial_message' => 'required|string|max:10000',
        ]);

        try {
            $conversation = DB::transaction(function () use ($validated) {
                $conversation = Conversation::create([
                    'user_id' => Auth::id(),
                    'title' => $validated['title'] ?: substr($validated['initial_message'], 0, 50) . '...',
                    'status' => 'active',
                ]);

                $userMessage = Message::create([
                    'conversation_id' => $conversation->id,
                    'role' => 'user',
                    'content' => $validated['initial_message'],
                ]);

                return $conversation;
            });

            return response()->json([
                'success' => true,
                'conversation' => $conversation->load('messages'),
                'message' => 'Conversation created successfully',
            ]);

        } catch (\Exception $e) {
            \Log::error('Conversation creation failed', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to create conversation. Please try again.',
            ], 500);
        }
    }

    /**
     * Send a message and get AI response (AJAX/JSON version)
     */
    public function sendMessage(Request $request, Conversation $conversation)
    {
        if ($conversation->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:10000',
            'use_rag' => 'boolean',
        ]);

        try {
            DB::beginTransaction();

            // Save user message
            $userMessage = Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'user',
                'content' => $validated['content'],
            ]);

            // Get conversation history
            $messages = $conversation->messages()
                ->orderBy('created_at')
                ->get()
                ->map(fn($msg) => [
                    'role' => $msg->role,
                    'content' => $msg->content,
                ])
                ->toArray();

            // Get RAG context if enabled
            $context = [];
            if ($validated['use_rag'] ?? true) {
                try {
                    $context = $this->ragService->getRelevantContext($validated['content'], 3);
                    \Log::info('RAG context retrieved', [
                        'query' => substr($validated['content'], 0, 100),
                        'context_count' => count($context),
                    ]);
                } catch (\Exception $e) {
                    \Log::warning('RAG context retrieval failed, proceeding without context', [
                        'error' => $e->getMessage(),
                    ]);
                    $context = [];
                }
            }

            // Get AI response
            $claudeResponse = $this->claudeService->sendMessage($messages, $context);
            $assistantContent = $this->claudeService->extractContent($claudeResponse);

            // Save assistant message
            $assistantMessage = Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $assistantContent,
                'sources' => $context, // Store sources for citation
            ]);

            // Update conversation timestamp
            $conversation->touch();

            DB::commit();

            // Broadcast new messages for real-time updates
            if (class_exists('\App\Events\MessageSent')) {
                broadcast(new \App\Events\MessageSent($userMessage, $conversation->id));
                broadcast(new \App\Events\MessageSent($assistantMessage, $conversation->id));
            }

            // Return JSON response for AJAX requests
            return response()->json([
                'success' => true,
                'user_message' => [
                    'id' => $userMessage->id,
                    'role' => $userMessage->role,
                    'content' => $userMessage->content,
                    'created_at' => $userMessage->created_at->toISOString(),
                ],
                'assistant_message' => [
                    'id' => $assistantMessage->id,
                    'role' => $assistantMessage->role,
                    'content' => $assistantMessage->content,
                    'sources' => $context,
                    'created_at' => $assistantMessage->created_at->toISOString(),
                ],
                'sources' => $context,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('Chat message error', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to send message. Please try again.',
            ], 500);
        }
    }

    /**
     * Delete a conversation
     */
    public function destroy(Conversation $conversation): JsonResponse
    {
        if ($conversation->user_id !== Auth::id()) {
            abort(403);
        }

        $conversation->update(['status' => 'deleted']);

        return response()->json(['message' => 'Conversation deleted successfully']);
    }

    /**
     * Archive a conversation
     */
    public function archive(Conversation $conversation): JsonResponse
    {
        if ($conversation->user_id !== Auth::id()) {
            abort(403);
        }

        $conversation->update(['status' => 'archived']);

        return response()->json(['message' => 'Conversation archived successfully']);
    }

    /**
     * Get conversation suggestions based on user's documents
     */
    public function suggestions(): JsonResponse
    {
        $ragStatus = $this->ragService->getStatus();

        $suggestions = [
            'Hello! How can I help you today?',
            'What are you working on?',
            'Tell me about your project',
        ];

        if ($ragStatus['ready']) {
            $suggestions = array_merge($suggestions, [
                'What information do you have about...',
                'Summarize your documents for me',
                'What are the main topics in your knowledge base?',
                'Help me find information about...',
                'What do your documents say about...',
            ]);
        }

        return response()->json([
            'suggestions' => $suggestions,
            'rag_status' => $ragStatus,
        ]);
    }

    /**
     * Get RAG status for the current user
     */
    public function ragStatus(): JsonResponse
    {
        return response()->json([
            'rag_status' => $this->ragService->getStatus(),
        ]);
    }
}