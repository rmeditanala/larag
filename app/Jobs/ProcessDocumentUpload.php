<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\DocumentChunk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessDocumentUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300; // 5 minutes
    public int $tries = 3;

    public function __construct(private Document $document)
    {
        $this->onQueue('document-processing');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $this->document->update(['status' => 'processing']);

            // Extract text content from document
            $content = $this->extractTextContent();

            if (empty($content)) {
                throw new \Exception('No content could be extracted from the document');
            }

            $this->document->update(['content' => $content]);

            // Split content into chunks
            $chunks = $this->splitIntoChunks($content);

            // Create document chunks
            foreach ($chunks as $index => $chunkContent) {
                DocumentChunk::create([
                    'document_id' => $this->document->id,
                    'content' => $chunkContent,
                    'chunk_order' => $index,
                ]);
            }

            // Dispatch job to generate embeddings
            GenerateEmbeddings::dispatch($this->document);

            $this->document->update(['status' => 'completed']);

        } catch (\Exception $e) {
            $this->document->update(['status' => 'failed']);

            Log::error('Document processing failed', [
                'document_id' => $this->document->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Extract text content from document based on MIME type
     */
    private function extractTextContent(): string
    {
        $filePath = $this->document->path;
        $mimeType = $this->document->mime_type;

        return match ($mimeType) {
            'text/plain' => Storage::get($filePath),
            'text/html' => $this->extractFromHtml(Storage::get($filePath)),
            'text/markdown', 'text/x-markdown' => Storage::get($filePath),
            'application/pdf' => $this->extractFromPdf($filePath),
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => $this->extractFromDocx($filePath),
            default => throw new \Exception("Unsupported file type: {$mimeType}"),
        };
    }

    /**
     * Extract text from HTML content
     */
    private function extractFromHtml(string $html): string
    {
        // Simple HTML tag removal (consider using a proper library)
        $content = strip_tags($html);
        return html_entity_decode($content, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Extract text from PDF
     */
    private function extractFromPdf(string $filePath): string
    {
        // Try using pdftotext command-line tool (common on most systems)
        $fullPath = Storage::path($filePath);

        // Check if pdftotext is available
        if (shell_exec('which pdftotext')) {
            try {
                $tempFile = tempnam(sys_get_temp_dir(), 'pdf_text_');
                exec("pdftotext '{$fullPath}' '{$tempFile}'", $output, $returnCode);

                if ($returnCode === 0 && file_exists($tempFile)) {
                    $content = file_get_contents($tempFile);
                    unlink($tempFile);
                    return trim($content);
                }
            } catch (\Exception $e) {
                Log::warning('pdftotext command failed', ['error' => $e->getMessage()]);
            }
        }

        // Fallback: try using PHP's built-in PDF parsing (basic)
        if (function_exists('file_get_contents')) {
            try {
                $pdfContent = file_get_contents($fullPath);

                // Simple text extraction from PDF (works for basic PDFs)
                if (preg_match_all('/BT(.*?)ET/s', $pdfContent, $matches)) {
                    $text = '';
                    foreach ($matches[1] as $match) {
                        // Remove PDF commands and extract text
                        $cleaned = preg_replace('/\[(.*?)\]/', '$1', $match);
                        $cleaned = preg_replace('/[\\\\][()]/', '', $cleaned);
                        $text .= $cleaned . ' ';
                    }
                    return trim($text);
                }

                // Even simpler extraction - find text between parentheses
                if (preg_match_all('/\((.*?)\)/', $pdfContent, $matches)) {
                    return implode(' ', $matches[1]);
                }
            } catch (\Exception $e) {
                Log::warning('Basic PDF parsing failed', ['error' => $e->getMessage()]);
            }
        }

        throw new \Exception('PDF text extraction failed. Please install pdftotext or upload a text file instead.');
    }

    /**
     * Extract text from DOCX (requires additional package)
     */
    private function extractFromDocx(string $filePath): string
    {
        // TODO: Implement DOCX text extraction
        // You might want to use packages like:
        // - phpoffice/phpword

        throw new \Exception('DOCX processing not implemented yet');
    }

    /**
     * Split content into chunks for embedding
     */
    private function splitIntoChunks(string $content): array
    {
        $maxChunkSize = 1000; // tokens
        $chunkOverlap = 200; // tokens

        // Simple text splitting - consider using more sophisticated methods
        $sentences = preg_split('/(?<=[.!?])\s+/', $content);
        $chunks = [];
        $currentChunk = '';

        foreach ($sentences as $sentence) {
            if (str_word_count($currentChunk . ' ' . $sentence) > $maxChunkSize) {
                if (!empty($currentChunk)) {
                    $chunks[] = trim($currentChunk);
                }
                $currentChunk = $sentence;
            } else {
                $currentChunk .= ' ' . $sentence;
            }
        }

        if (!empty($currentChunk)) {
            $chunks[] = trim($currentChunk);
        }

        return array_filter($chunks);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        $this->document->update(['status' => 'failed']);

        Log::error('Document processing job failed', [
            'document_id' => $this->document->id,
            'error' => $exception->getMessage(),
        ]);
    }
}