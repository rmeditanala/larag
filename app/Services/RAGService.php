<?php

namespace App\Services;

use App\Models\DocumentChunk;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RAGService
{
    private ClaudeApiService $claudeService;
    private array $config;

    public function __construct(ClaudeApiService $claudeService)
    {
        $this->claudeService = $claudeService;
        $this->config = config('services.vector_db');
    }

    /**
     * Get relevant context from documents for a given query
     */
    public function getRelevantContext(string $query, int $maxResults = 5): array
    {
        try {
            // Generate query embedding
            $queryEmbedding = $this->generateQueryEmbedding($query);

            if (!$queryEmbedding) {
                Log::warning('Failed to generate query embedding');
                return [];
            }

            // Search vector database
            $vectorResults = $this->searchVectorDatabase($queryEmbedding, $maxResults);

            // Retrieve actual document chunks
            $context = $this->retrieveDocumentChunks($vectorResults);

            return $context;

        } catch (\Exception $e) {
            Log::error('RAG context retrieval failed', [
                'query' => substr($query, 0, 100),
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Generate embedding for the user query
     */
    private function generateQueryEmbedding(string $query): ?array
    {
        $provider = config('services.embedding.provider', 'huggingface');

        try {
            return match ($provider) {
                'huggingface' => $this->generateHuggingFaceEmbedding($query),
                'openai' => $this->generateOpenAIEmbedding($query),
                'cohere' => $this->generateCohereEmbedding($query),
                default => throw new \Exception("Unsupported embedding provider: {$provider}"),
            };
        } catch (\Exception $e) {
            Log::error('Query embedding generation failed', [
                'query' => substr($query, 0, 100),
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Generate embedding using Hugging Face
     */
    private function generateHuggingFaceEmbedding(string $text): ?array
    {
        $apiKey = config('services.embedding.huggingface.api_key');
        // Use a proper embedding model instead of sentence similarity
        $model = config('services.embedding.huggingface.model', 'intfloat/e5-small-v2');

        if (!$apiKey) {
            throw new \Exception('Hugging Face API key not configured');
        }

        try {
            // Use the feature extraction pipeline for embeddings
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(30)
            ->post("https://router.huggingface.co/pipeline/feature-extraction/{$model}", [
                'inputs' => [$text], // Send as array for feature extraction
                'options' => [
                    'use_cache' => false,
                    'wait_for_model' => true,
                ],
            ]);

            if (!$response->successful()) {
                throw new \Exception("Hugging Face API request failed: {$response->body()}");
            }

            $data = $response->json();

            // Feature extraction returns embeddings directly
            if (is_array($data) && isset($data[0][0]) && is_array($data[0][0])) {
                return $data[0][0]; // Return the embedding vector
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Hugging Face embedding failed', [
                'error' => $e->getMessage(),
                'model' => $model,
                'text_length' => strlen($text),
            ]);
            return null;
        }
    }

    /**
     * Generate embedding using OpenAI
     */
    private function generateOpenAIEmbedding(string $text): ?array
    {
        $apiKey = config('services.embedding.openai.api_key');
        $model = config('services.embedding.openai.model', 'text-embedding-3-small');

        if (!$apiKey) {
            throw new \Exception('OpenAI API key not configured');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(30)
            ->post('https://api.openai.com/v1/embeddings', [
                'model' => $model,
                'input' => $text,
            ]);

            if (!$response->successful()) {
                throw new \Exception("OpenAI API request failed: {$response->body()}");
            }

            $data = $response->json();
            return $data['data'][0]['embedding'] ?? null;

        } catch (\Exception $e) {
            Log::error('OpenAI embedding failed', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Generate embedding using Cohere
     */
    private function generateCohereEmbedding(string $text): ?array
    {
        $apiKey = config('services.embedding.cohere.api_key');
        $model = config('services.embedding.cohere.model', 'embed-english-v3.0');

        if (!$apiKey) {
            throw new \Exception('Cohere API key not configured');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(30)
            ->post('https://api.cohere.ai/v1/embed', [
                'model' => $model,
                'texts' => [$text],
                'input_type' => 'search_query',
            ]);

            if (!$response->successful()) {
                throw new \Exception("Cohere API request failed: {$response->body()}");
            }

            $data = $response->json();
            return $data['embeddings'][0] ?? null;

        } catch (\Exception $e) {
            Log::error('Cohere embedding failed', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Search vector database for similar chunks
     */
    private function searchVectorDatabase(array $queryEmbedding, int $maxResults): array
    {
        $vectorDbType = $this->config['type'] ?? 'pinecone';

        return match ($vectorDbType) {
            'pinecone' => $this->searchPinecone($queryEmbedding, $maxResults),
            'weaviate' => $this->searchWeaviate($queryEmbedding, $maxResults),
            default => $this->searchLocalDatabase($queryEmbedding, $maxResults),
        };
    }

    /**
     * Search Pinecone vector database
     */
    private function searchPinecone(array $queryEmbedding, int $maxResults): array
    {
        $apiKey = $this->config['pinecone']['api_key'];
        $environment = $this->config['pinecone']['environment'];
        $index = $this->config['pinecone']['index'];

        if (!$apiKey || !$environment || !$index) {
            throw new \Exception('Pinecone configuration missing');
        }

        try {
            Log::error('queryEmbedding ' . json_encode($queryEmbedding));
            $response = Http::withHeaders([
                'Api-Key' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)
            // ->post("https://{$index}-{$environment}.pinecone.io/v1/query", [
            ->post("https://larag-adcj3t4.svc.aped-4627-b74a.pinecone.io/query", [
                'vector' => $queryEmbedding,
                'topK' => $maxResults,
                'includeMetadata' => true,
                'includeValues' => false,
            ]);

            Log::error('response' . $response->getStatusCode());

            if (!$response->successful()) {
                throw new \Exception("Pinecone search failed: {$response->body()}");
            }

            $data = $response->json();
            return $data['matches'] ?? [];

        } catch (\Exception $e) {
            Log::error('Pinecone search failed', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Fallback search using local database (less efficient)
     */
    private function searchLocalDatabase(array $queryEmbedding, int $maxResults): array
    {
        // This is a simplified fallback that searches by keyword
        // In production, you'd want proper vector similarity search

        $chunks = DocumentChunk::with('document')
            ->whereNotNull('embedding')
            ->limit($maxResults * 2) // Get more to potentially filter
            ->get();

        // Simple keyword matching as fallback
        $results = [];
        foreach ($chunks as $chunk) {
            $results[] = [
                'id' => $chunk->id,
                'score' => rand(0.5, 1.0), // Dummy similarity score
                'metadata' => [
                    'document_id' => $chunk->document_id,
                    'chunk_id' => $chunk->id,
                    'content' => $chunk->content,
                    'title' => $chunk->document->title,
                ],
            ];
        }

        return array_slice($results, 0, $maxResults);
    }

    /**
     * Retrieve document chunks from search results
     */
    private function retrieveDocumentChunks(array $vectorResults): array
    {
        $context = [];

        foreach ($vectorResults as $result) {
            $chunkId = $result['metadata']['chunk_id'] ?? null;

            if ($chunkId) {
                $chunk = DocumentChunk::with('document')->find($chunkId);

                if ($chunk) {
                    $context[] = [
                        'id' => $chunk->id,
                        'title' => $chunk->document->title,
                        'content' => $chunk->content,
                        'score' => $result['score'] ?? 1.0,
                        'document_id' => $chunk->document_id,
                    ];
                }
            }
        }

        return $context;
    }

    /**
     * Check if RAG is properly configured and has data
     */
    public function isReady(): bool
    {
        try {
            $hasEmbeddingProvider = !empty(config('services.embedding.provider'));
            $hasApiKey = !empty(config('services.embedding.' . config('services.embedding.provider') . '.api_key'));
            $hasDocuments = DocumentChunk::whereNotNull('embedding')->count() > 0;

            return $hasEmbeddingProvider && $hasApiKey && $hasDocuments;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get RAG status information
     */
    public function getStatus(): array
    {
        return [
            'ready' => $this->isReady(),
            'embedding_provider' => config('services.embedding.provider'),
            'vector_db_type' => $this->config['type'] ?? 'none',
            'processed_documents' => DocumentChunk::whereNotNull('embedding')->count(),
            'total_chunks' => DocumentChunk::count(),
        ];
    }
}