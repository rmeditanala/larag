<?php

echo "🤖 Simple AI Test\n\n";

// Test 1: Check Claude API configuration
echo "1. Claude API Configuration:\n";
$claudeKey = $_ENV['CLAUDE_API_KEY'] ?? null;
if ($claudeKey) {
    echo "✅ Claude API key found\n";
    echo "   Key starts with: " . substr($claudeKey, 0, 10) . "...\n";
} else {
    echo "❌ Claude API key NOT found in environment\n";
    echo "   Please add CLAUDE_API_KEY to your .env file\n";
}

echo "\n";

// Test 2: Check embedding configuration
echo "2. Embedding Configuration:\n";
$embeddingProvider = $_ENV['EMBEDDING_PROVIDER'] ?? 'not set';
echo "   Provider: " . $embeddingProvider . "\n";

switch ($embeddingProvider) {
    case 'huggingface':
        $hfKey = $_ENV['HUGGINGFACE_API_KEY'] ?? null;
        echo "   Hugging Face API Key: " . ($hfKey ? '✅ Set' : '❌ Not set') . "\n";
        break;
    case 'openai':
        $openaiKey = $_ENV['OPENAI_API_KEY'] ?? null;
        echo "   OpenAI API Key: " . ($openaiKey ? '✅ Set' : '❌ Not set') . "\n";
        break;
    case 'cohere':
        $cohereKey = $_ENV['COHERE_API_KEY'] ?? null;
        echo "   Cohere API Key: " . ($cohereKey ? '✅ Set' : '❌ Not set') . "\n";
        break;
    default:
        echo "   ⚠️  Unknown or unset embedding provider\n";
        echo "   Set EMBEDDING_PROVIDER to huggingface, openai, or cohere\n";
}

echo "\n";

// Test 3: Quick Claude API test
echo "3. Quick Claude API Test:\n";
if ($claudeKey) {
    try {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.anthropic.com/v1/messages');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'x-api-key: ' . $claudeKey,
            'Content-Type: application/json',
            'anthropic-version: 2023-06-01'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'model' => 'claude-3-haiku-20240307',
            'max_tokens' => 10,
            'messages' => [
                ['role' => 'user', 'content' => 'Say hello']
            ]
        ]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            echo "✅ Claude API connection successful\n";
            $data = json_decode($response, true);
            if (isset($data['content'][0]['text'])) {
                echo "   Response: " . trim($data['content'][0]['text']) . "\n";
            }
        } else {
            echo "❌ Claude API connection failed (HTTP " . $httpCode . ")\n";
            echo "   Response: " . substr($response, 0, 100) . "...\n";
        }
    } catch (Exception $e) {
        echo "❌ Claude API test failed: " . $e->getMessage() . "\n";
    }
} else {
    echo "⚠️  Skipping Claude API test - no API key\n";
}

echo "\n🏁 Simple test complete!\n\n";

echo "Next steps:\n";
echo "1. Make sure CLAUDE_API_KEY is set in .env\n";
echo "2. Set EMBEDDING_PROVIDER=huggingface (recommended)\n";
echo "3. Add HUGGINGFACE_API_KEY=hf_your_token_here\n";
echo "4. Run: php artisan ai:setup-test-docs\n";
echo "5. Run: php artisan queue:work\n";
echo "6. Start your application and test the chat!\n";