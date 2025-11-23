<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClaudeApiService
{
    private string $apiKey;
    private string $baseUrl;
    private PendingRequest $client;

    public function __construct()
    {
        $this->apiKey = config('services.claude.api_key');
        $this->baseUrl = config('services.claude.base_url', 'https://api.anthropic.com/v1');

        $this->client = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'anthropic-version' => '2023-06-01',
        ])->timeout(60);
    }

    /**
     * Send a message to Claude API with optional context
     */
    public function sendMessage(array $messages, array $context = [], string $model = 'claude-3-haiku-20240307'): array
    {
        try {
            $systemPrompt = $this->buildSystemPrompt($context);

            $payload = [
                'model' => $model,
                'max_tokens' => 4000,
                'system' => $systemPrompt,
                'messages' => $this->formatMessages($messages),
                'stream' => false,
            ];

            $response = $this->client->post("{$this->baseUrl}/messages", $payload);

            if (!$response->successful()) {
                throw new \Exception("Claude API request failed: {$response->status()} - {$response->body()}");
            }

            return $response->json();

        } catch (\Exception $e) {
            Log::error('Claude API Error', [
                'error' => $e->getMessage(),
                'messages' => $messages,
                'context' => $context,
            ]);

            throw $e;
        }
    }

    /**
     * Send streaming message to Claude API
     */
    public function streamMessage(array $messages, array $context = [], string $model = 'claude-3-haiku-20240307')
    {
        $systemPrompt = $this->buildSystemPrompt($context);

        $payload = [
            'model' => $model,
            'max_tokens' => 4000,
            'system' => $systemPrompt,
            'messages' => $this->formatMessages($messages),
            'stream' => true,
        ];

        return $this->client->post("{$this->baseUrl}/messages", $payload);
    }

    /**
     * Build system prompt with context from RAG
     */
    private function buildSystemPrompt(array $context): string
    {
        if (empty($context)) {
            return $this->getDefaultSystemPrompt();
        }

        $contextText = collect($context)
            ->map(fn($item) => "Source: {$item['title']}\n{$item['content']}")
            ->implode("\n\n");

        return "You are a helpful AI assistant with access to the following contextual information. Use this context to provide accurate, relevant answers to the user's questions. Always cite your sources when using information from the context.\n\nContext:\n{$contextText}\n\nInstructions:\n- Use the provided context to answer questions when relevant\n- Always cite sources using the format [Source: Title]\n- If the context doesn't contain relevant information, say so clearly\n- Be helpful, accurate, and concise\n- Do not make up information not present in the context";
    }

    /**
     * Get default system prompt
     */
    private function getDefaultSystemPrompt(): string
    {
        return "You are a helpful AI assistant. Be concise, accurate, and helpful in your responses.";
    }

    /**
     * Format messages for Claude API
     */
    private function formatMessages(array $messages): array
    {
        return collect($messages)
            ->map(fn($msg) => [
                'role' => $msg['role'],
                'content' => $msg['content'],
            ])
            ->toArray();
    }

    /**
     * Extract content from Claude response
     */
    public function extractContent(array $response): string
    {
        return $response['content'][0]['text'] ?? '';
    }

    /**
     * Get available models
     */
    public function getAvailableModels(): array
    {
        return [
            'claude-3-haiku-20240307' => 'Claude 3 Haiku (Fast, cost-effective)',
            'claude-3-sonnet-20240229' => 'Claude 3 Sonnet (Balanced)',
            'claude-3-opus-20240229' => 'Claude 3 Opus (Most capable)',
        ];
    }

    /**
     * Validate API key
     */
    public function validateApiKey(): bool
    {
        try {
            $response = $this->client->get("{$this->baseUrl}/messages");
            return $response->status() !== 401;
        } catch (\Exception $e) {
            return false;
        }
    }
}