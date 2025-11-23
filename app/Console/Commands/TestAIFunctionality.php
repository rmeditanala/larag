<?php

namespace App\Console\Commands;

use App\Services\ClaudeApiService;
use App\Services\RAGService;
use Illuminate\Console\Command;

class TestAIFunctionality extends Command
{
    protected $signature = 'ai:test';
    protected $description = 'Test AI functionality including Claude API and RAG';

    public function __construct(
        private ClaudeApiService $claudeService,
        private RAGService $ragService
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $this->info('🤖 Testing AI Functionality...');
        $this->newLine();

        // Test 1: Claude API Configuration
        $this->step('1. Testing Claude API Configuration');
        $this->testClaudeAPI();

        // Test 2: RAG Status
        $this->step('2. Testing RAG Configuration');
        $this->testRAGStatus();

        // Test 3: Simple Claude Call
        $this->step('3. Testing Claude API Call');
        $this->testClaudeCall();

        $this->newLine();
        $this->info('✅ AI functionality test completed!');
    }

    private function step(string $description): void
    {
        $this->newLine();
        $this->line($description);
        $this->line(str_repeat('-', strlen($description)));
    }

    private function testClaudeAPI(): void
    {
        try {
            $apiKey = config('services.claude.api_key');

            if (empty($apiKey)) {
                $this->error('❌ Claude API key not configured');
                $this->line('Please set CLAUDE_API_KEY in your .env file');
                return;
            }

            $this->info('✅ Claude API key is configured');

            // Test API key validation
            if ($this->claudeService->validateApiKey()) {
                $this->info('✅ Claude API key is valid');
            } else {
                $this->error('❌ Claude API key is invalid');
            }

        } catch (\Exception $e) {
            $this->error('❌ Claude API test failed: ' . $e->getMessage());
        }
    }

    private function testRAGStatus(): void
    {
        try {
            $status = $this->ragService->getStatus();

            $this->table(
                ['Component', 'Status', 'Details'],
                [
                    ['RAG Ready', $status['ready'] ? '✅ Yes' : '❌ No', ''],
                    ['Embedding Provider', '✅ ' . $status['embedding_provider'], ''],
                    ['Vector Database', $status['vector_db_type'], ''],
                    ['Processed Documents', $status['processed_documents'], 'chunks'],
                    ['Total Chunks', $status['total_chunks'], 'chunks'],
                ]
            );

            if (!$status['ready']) {
                $this->warn('⚠️  RAG is not ready. Upload and process some documents first.');
            }

        } catch (\Exception $e) {
            $this->error('❌ RAG status test failed: ' . $e->getMessage());
        }
    }

    private function testClaudeCall(): void
    {
        try {
            $this->line('Testing Claude API call with a simple question...');

            $messages = [
                [
                    'role' => 'user',
                    'content' => 'What is 2 + 2? Please give a very short answer.'
                ]
            ];

            $response = $this->claudeService->sendMessage($messages);
            $content = $this->claudeService->extractContent($response);

            if (!empty($content)) {
                $this->info('✅ Claude API call successful');
                $this->line('Response: ' . substr($content, 0, 100) . (strlen($content) > 100 ? '...' : ''));
            } else {
                $this->error('❌ Claude API returned empty response');
            }

        } catch (\Exception $e) {
            $this->error('❌ Claude API call failed: ' . $e->getMessage());
            $this->error('Please check your API key and internet connection');
        }
    }
}