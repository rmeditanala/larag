<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Jobs\ProcessDocumentUpload;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DocumentController extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Display the documents management interface
     */
    public function index()
    {
        $documents = Document::forUser(Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Documents/Index', [
            'documents' => $documents,
        ]);
    }

    /**
     * Upload a new document
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
            'title' => 'required|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
        ]);

        try {
            $file = $validated['file'];
            $this->validateFileType($file);

            // Store file
            $path = $file->store('documents', 'local');

            // Create document record
            $document = Document::create([
                'user_id' => Auth::id(),
                'title' => $validated['title'],
                'filename' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'tags' => $validated['tags'] ?? [],
                'status' => 'uploading',
            ]);

            // Dispatch processing job
            ProcessDocumentUpload::dispatch($document);

            return response()->json([
                'document' => $document,
                'message' => 'Document uploaded successfully. Processing will begin shortly.',
            ]);

        } catch (\Exception $e) {
            // Clean up file if document creation failed
            if (isset($path) && Storage::exists($path)) {
                Storage::delete($path);
            }

            return response()->json([
                'error' => 'Failed to upload document: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get a specific document
     */
    public function show(Document $document): JsonResponse
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        $document->load('chunks');

        return response()->json([
            'document' => $document,
        ]);
    }

    /**
     * Update document metadata
     */
    public function update(Request $request, Document $document): JsonResponse
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'tags' => 'sometimes|array',
            'tags.*' => 'string|max:50',
        ]);

        $document->update($validated);

        return response()->json([
            'document' => $document,
            'message' => 'Document updated successfully',
        ]);
    }

    /**
     * Delete a document
     */
    public function destroy(Document $document): JsonResponse
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        try {
            // Delete file from storage
            if (Storage::exists($document->path)) {
                Storage::delete($document->path);
            }

            // TODO: Remove from vector database

            // Delete document and related chunks
            $document->chunks()->delete();
            $document->delete();

            return response()->json([
                'message' => 'Document deleted successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to delete document: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get document processing status
     */
    public function status(Document $document): JsonResponse
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        $document->load('chunks');

        return response()->json([
            'status' => $document->status,
            'chunks_count' => $document->chunks->count(),
            'processed_chunks' => $document->chunks->whereNotNull('embedding')->count(),
        ]);
    }

    /**
     * Validate file type
     */
    private function validateFileType(UploadedFile $file): void
    {
        $allowedMimeTypes = [
            'text/plain',
            'text/html',
            'text/markdown',
            'text/x-markdown',
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            throw new \Exception('Invalid file type. Allowed types: TXT, HTML, MD, PDF, DOCX');
        }
    }

    /**
     * Get supported file types
     */
    public function supportedTypes(): JsonResponse
    {
        return response()->json([
            'types' => [
                'text/plain' => 'Text Files (.txt)',
                'text/html' => 'HTML Files (.html)',
                'text/markdown' => 'Markdown Files (.md)',
                'application/pdf' => 'PDF Documents (.pdf)',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'Word Documents (.docx)',
            ],
            'max_size' => 10240, // 10MB in KB
        ]);
    }
}