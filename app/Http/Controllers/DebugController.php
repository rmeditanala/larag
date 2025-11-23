<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Conversation;
use App\Models\Message;

class DebugController extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function testMessage(Request $request, Conversation $conversation): JsonResponse
    {
        // Log the incoming request
        \Log::info('Debug message request', [
            'conversation_id' => $conversation->id,
            'payload' => $request->all(),
            'user_id' => Auth::id(),
            'conversation_user_id' => $conversation->user_id,
        ]);

        try {
            $validated = $request->validate([
                'content' => 'required|string|max:10000',
                'use_rag' => 'boolean',
            ]);

            \Log::info('Validation passed', ['validated' => $validated]);

            // Simulate the exact logic from ChatController
            DB::beginTransaction();

            // Save user message
            $userMessage = Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'user',
                'content' => $validated['content'],
            ]);

            \Log::info('User message created', ['id' => $userMessage->id]);

            // Simple mock assistant response for testing
            $assistantMessage = Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => 'Debug response: ' . $validated['content'] . ' = 8',
                'sources' => [],
            ]);

            \Log::info('Assistant message created', ['id' => $assistantMessage->id]);

            $conversation->touch();
            DB::commit();

            \Log::info('Transaction committed successfully');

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
                    'sources' => [],
                    'created_at' => $assistantMessage->created_at->toISOString(),
                ],
                'sources' => [],
                'debug' => [
                    'conversation_id' => $conversation->id,
                    'user_id' => Auth::id(),
                    'timestamp' => now()->toISOString(),
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('Debug message error', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to send message: ' . $e->getMessage(),
                'debug' => [
                    'conversation_id' => $conversation->id,
                    'user_id' => Auth::id(),
                ]
            ], 500);
        }
    }

    public function testConversation(int $id): JsonResponse
    {
        $conversation = Conversation::with('messages')->find($id);

        if (!$conversation) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'conversation' => $conversation,
            'messages' => $conversation->messages,
            'message_count' => $conversation->messages->count(),
        ]);
    }
}