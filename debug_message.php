<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Debugging Message API...\n\n";

// Simulate the exact request from your curl
$payload = [
    'content' => '4 + 4',
    'use_rag' => true
];

echo "1. Testing payload validation:\n";
echo "   Content: " . $payload['content'] . "\n";
echo "   Use RAG: " . ($payload['use_rag'] ? 'true' : 'false') . "\n";

echo "\n2. Testing database connection:\n";
try {
    $count = \App\Models\Conversation::count();
    echo "   Total conversations: " . $count . "\n";

    $messageCount = \App\Models\Message::count();
    echo "   Total messages: " . $messageCount . "\n";
} catch (Exception $e) {
    echo "   ❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n3. Testing Claude API:\n";
try {
    $claudeService = app(\App\Services\ClaudeApiService::class);
    $apiKey = config('services.claude.api_key');

    if ($apiKey) {
        echo "   ✅ Claude API key configured\n";

        // Test a simple Claude call
        $messages = [
            ['role' => 'user', 'content' => $payload['content']]
        ];

        echo "   Calling Claude with: " . $messages[0]['content'] . "\n";

        try {
            $response = $claudeService->sendMessage($messages);
            $content = $claudeService->extractContent($response);
            echo "   ✅ Claude response: " . $content . "\n";
        } catch (Exception $e) {
            echo "   ❌ Claude API call failed: " . $e->getMessage() . "\n";
        }
    } else {
        echo "   ❌ Claude API key NOT configured\n";
    }
} catch (Exception $e) {
    echo "   ❌ Claude service error: " . $e->getMessage() . "\n";
}

echo "\n4. Testing message creation simulation:\n";
try {
    // Find conversation 12
    $conversation = \App\Models\Conversation::find(12);

    if ($conversation) {
        echo "   ✅ Found conversation 12: " . $conversation->title . "\n";
        echo "   User ID: " . $conversation->user_id . "\n";

        // Try to create a test message
        $userMessage = new \App\Models\Message();
        $userMessage->conversation_id = 12;
        $userMessage->role = 'user';
        $userMessage->content = $payload['content'];
        $userMessage->save();

        echo "   ✅ Created user message with ID: " . $userMessage->id . "\n";

        // Test assistant message
        $assistantMessage = new \App\Models\Message();
        $assistantMessage->conversation_id = 12;
        $assistantMessage->role = 'assistant';
        $assistantMessage->content = 'The answer is 8';
        $assistantMessage->save();

        echo "   ✅ Created assistant message with ID: " . $assistantMessage->id . "\n";

        // Count messages in conversation
        $conversationMessages = \App\Models\Message::where('conversation_id', 12)->count();
        echo "   Total messages in conversation 12: " . $conversationMessages . "\n";

    } else {
        echo "   ❌ Conversation 12 not found\n";

        // Create conversation 12 if it doesn't exist
        echo "   Creating conversation 12...\n";
        $newConversation = \App\Models\Conversation::create([
            'user_id' => 1, // Assuming user ID 1 exists
            'title' => 'Test Conversation 12',
            'status' => 'active',
        ]);
        echo "   ✅ Created conversation 12 with ID: " . $newConversation->id . "\n";
    }

} catch (Exception $e) {
    echo "   ❌ Message creation error: " . $e->getMessage() . "\n";
    echo "   Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n5. Testing API response format:\n";
try {
    // Simulate the expected JSON response format
    $mockResponse = [
        'success' => true,
        'user_message' => [
            'id' => 999,
            'role' => 'user',
            'content' => $payload['content'],
            'created_at' => now()->toISOString(),
        ],
        'assistant_message' => [
            'id' => 1000,
            'role' => 'assistant',
            'content' => 'The answer is 8',
            'sources' => [],
            'created_at' => now()->toISOString(),
        ],
        'sources' => [],
    ];

    echo "   Expected response format:\n";
    echo json_encode($mockResponse, JSON_PRETTY_PRINT) . "\n";

} catch (Exception $e) {
    echo "   ❌ Response format error: " . $e->getMessage() . "\n";
}

echo "\n🏁 Debug complete!\n\n";

echo "Checklist:\n";
echo "1. ✅ Payload format is correct\n";
echo "2. ❓ Database connection\n";
echo "3. ❓ Claude API configuration\n";
echo "4. ❓ Message creation\n";
echo "5. ✅ Response format defined\n";