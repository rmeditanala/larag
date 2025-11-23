<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$kernel->bootstrap();

echo "🔍 Debugging AI Services...\n\n";

// Check Claude API Service
echo "1. Checking ClaudeApiService:\n";
try {
    $claudeService = app(\App\Services\ClaudeApiService::class);
    echo "✅ ClaudeApiService loaded successfully\n";

    $apiKey = config('services.claude.api_key');
    if ($apiKey) {
        echo "✅ Claude API key is configured\n";
    } else {
        echo "❌ Claude API key is NOT configured\n";
    }
} catch (Exception $e) {
    echo "❌ ClaudeApiService error: " . $e->getMessage() . "\n";
}

echo "\n";

// Check RAG Service
echo "2. Checking RAGService:\n";
try {
    $ragService = app(\App\Services\RAGService::class);
    echo "✅ RAGService loaded successfully\n";

    $status = $ragService->getStatus();
    echo "RAG Status:\n";
    echo "- Ready: " . ($status['ready'] ? 'Yes' : 'No') . "\n";
    echo "- Embedding Provider: " . $status['embedding_provider'] . "\n";
    echo "- Vector DB: " . $status['vector_db_type'] . "\n";
    echo "- Processed Documents: " . $status['processed_documents'] . "\n";
} catch (Exception $e) {
    echo "❌ RAGService error: " . $e->getMessage() . "\n";
}

echo "\n";

// Check configuration
echo "3. Checking Configuration:\n";
echo "Embedding Provider: " . config('services.embedding.provider', 'not set') . "\n";
echo "Hugging Face API Key: " . (config('services.embedding.huggingface.api_key') ? 'Set' : 'Not set') . "\n";
echo "OpenAI API Key: " . (config('services.embedding.openai.api_key') ? 'Set' : 'Not set') . "\n";

echo "\n🔍 Debug complete!\n";