<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\DocumentChunk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenerateEmbeddings implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600; // 10 minutes
    public int $tries = 3;

    public function __construct(private Document $document)
    {
        $this->onQueue('embeddings');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $chunks = $this->document->chunks()->get();

            foreach ($chunks as $chunk) {
                $embedding = $this->generateEmbedding($chunk->content);

                if ($embedding) {
                    $chunk->update(['embedding' => $embedding]);

                    // Store in vector database
                    $this->storeInVectorDatabase($chunk, $embedding);
                }
            }

            Log::info('Embeddings generated successfully', [
                'document_id' => $this->document->id,
                'chunks_processed' => $chunks->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Embedding generation failed', [
                'document_id' => $this->document->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Generate embedding for a single piece of text
     */
    private function generateEmbedding(string $text): ?array
    {
        $provider = config('services.embedding.provider', 'openai');

        return match ($provider) {
            'openai' => $this->generateOpenAIEmbedding($text),
            'cohere' => $this->generateCohereEmbedding($text),
            'huggingface' => $this->generateHuggingFaceEmbedding($text),
            'sentence_transformers' => $this->generateLocalEmbedding($text),
            default => throw new \Exception("Unsupported embedding provider: {$provider}"),
        };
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
            Log::error('OpenAI embedding generation failed', [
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
                'Request-Source' => 'laravel-chatbot',
            ])->timeout(30)
            ->post('https://api.cohere.ai/v1/embed', [
                'model' => $model,
                'texts' => [$text],
                'input_type' => 'search_document',
            ]);

            if (!$response->successful()) {
                throw new \Exception("Cohere API request failed: {$response->body()}");
            }

            $data = $response->json();
            return $data['embeddings'][0] ?? null;

        } catch (\Exception $e) {
            Log::error('Cohere embedding generation failed', [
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
        // $model = config('services.embedding.huggingface.model', 'intfloat/e5-small-v2');
        $model = config('services.embedding.huggingface.model', 'sentence-transformers/all-MiniLM-L6-v2');

        if (!$apiKey) {
            throw new \Exception('Hugging Face API key not configured');
        }

        try {
            Log::error('text' . $text);
          
            // Use the feature extraction pipeline for embeddings
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(30)
            ->post("https://router.huggingface.co/pipeline/feature-extraction/{$model}", [
            // ->post("https://api-inference.huggingface.co/models/{$model}", [
                'inputs' => $text, // Send as array for feature extraction
                // 'sentences' => [$text], // Send as array for feature extraction
                'options' => [
                    'use_cache' => false,
                    'wait_for_model' => true,
                ],
            ]);

            Log::error('response' . $response->body());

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
            Log::error('Hugging Face embedding generation failed', [
                'error' => $e->getMessage(),
                'model' => $model,
                'text_length' => strlen($text),
            ]);
            return null;
        }
    }

    /**
     * Generate embedding locally using sentence-transformers (Python required)
     */
    private function generateLocalEmbedding(string $text): ?array
    {
        // This requires Python setup with sentence-transformers
        // For now, return null to indicate not implemented
        Log::warning('Local embedding generation not implemented yet');
        return null;
    }

    /**
     * Store embedding in vector database
     */
    private function storeInVectorDatabase(DocumentChunk $chunk, array $embedding): void
    {
        $vectorDbType = config('services.vector_db.type', 'pinecone');

        match ($vectorDbType) {
            'pinecone' => $this->storeInPinecone($chunk, $embedding),
            'weaviate' => $this->storeInWeaviate($chunk, $embedding),
            default => throw new \Exception("Unsupported vector database: {$vectorDbType}"),
        };
    }

    /**
     * Store in Pinecone vector database
     */
    private function storeInPinecone(DocumentChunk $chunk, array $embedding): void
    {
        $apiKey = config('services.vector_db.pinecone.api_key');
        $environment = config('services.vector_db.pinecone.environment');
        $index = config('services.vector_db.pinecone.index');

        if (!$apiKey || !$environment || !$index) {
            throw new \Exception('Pinecone configuration missing');
        }

        $vectorId = "doc_{$chunk->document_id}_chunk_{$chunk->id}";

        try {
            $response = Http::withHeaders([
                'Api-Key' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)
            // ->post("https://{$index}-{$environment}.svc.pinecone.io/vectors/upsert", [
            ->post("https://{$index}-{$environment}.pinecone.io/vectors/upsert", [
                'vectors' => [
                    [
                        'id' => $vectorId,
                        'values' => $embedding,
                        'metadata' => [
                            'document_id' => $chunk->document_id,
                            'chunk_id' => $chunk->id,
                            'content' => substr($chunk->content, 0, 1000), // Limit metadata size
                            'title' => $chunk->document->title,
                        ],
                    ],
                ],
            ]);

            if (!$response->successful()) {
                throw new \Exception("Pinecone upsert failed: {$response->body()}");
            }

            // Update chunk with vector ID
            $chunk->update(['vector_id' => $vectorId]);

        } catch (\Exception $e) {
            Log::error('Pinecone storage failed', [
                'chunk_id' => $chunk->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Store in Weaviate vector database
     */
    private function storeInWeaviate(DocumentChunk $chunk, array $embedding): void
    {
        // TODO: Implement Weaviate storage
        throw new \Exception('Weaviate storage not implemented yet');
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Embedding generation job failed', [
            'document_id' => $this->document->id,
            'error' => $exception->getMessage(),
        ]);
    }
}