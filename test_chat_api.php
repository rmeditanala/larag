<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 Testing Chat API End-to-End...\n\n";

// Step 1: Check if we're authenticated
echo "1. Authentication Status:\n";
try {
    if (auth()->check()) {
        echo "   ✅ User is authenticated (ID: " . auth()->id() . ")\n";
    } else {
        echo "   ❌ User not authenticated\n";
        echo "   Please login first and try again\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "   ❌ Authentication error: " . $e->getMessage() . "\n";
}

echo "\n2. Database Connection:\n";
try {
    $conversationCount = \App\Models\Conversation::count();
    $messageCount = \App\Models\Message::count();
    echo "   ✅ Connected to database\n";
    echo "   Conversations: " . $conversationCount . "\n";
    echo "   Messages: " . $messageCount . "\n";
} catch (Exception $e) {
    echo "   ❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n3. Testing Message Creation Directly:\n";
try {
    // Create a test conversation
    $testConversation = \App\Models\Conversation::create([
        'user_id' => auth()->id(),
        'title' => 'Test Direct API',
        'status' => 'active',
    ]);
    echo "   ✅ Created test conversation (ID: " . $testConversation->id . ")\n";

    // Create a test message
    $testMessage = \App\Models\Message::create([
        'conversation_id' => $testConversation->id,
        'role' => 'user',
        'content' => 'This is a test message',
    ]);
    echo "   ✅ Created test message (ID: " . $testMessage->id . ")\n";

    // Create assistant message
    $assistantMessage = \App\Models\Message::create([
        'conversation_id' => $testConversation->id,
        'role' => 'assistant',
        'content' => 'This is a test assistant response',
    ]);
    echo "   ✅ Created assistant message (ID: " . $assistantMessage->id . ")\n";

    // Verify they were created
    $messages = \App\Models\Message::where('conversation_id', $testConversation->id)->get();
    echo "   ✅ Retrieved " . $messages->count() . " messages from database\n";

} catch (Exception $e) {
    echo "   ❌ Direct creation failed: " . $e->getMessage() . "\n";
    echo "   " . $e->getTraceAsString() . "\n";
}

echo "\n4. Testing ChatController Directly:\n";
try {
    $controller = new \App\Http\Controllers\ChatController(
        app(\App\Services\ClaudeApiService::class),
        app(\App\Services\RAGService::class)
    );

    // Create a mock request
    $mockRequest = new \Illuminate\Http\Request();
    $mockRequest->merge([
        'content' => 'Test from direct controller',
        'use_rag' => false,
    ]);

    // Find or create a conversation
    $conversation = \App\Models\Conversation::where('user_id', auth()->id())->first();
    if (!$conversation) {
        $conversation = \App\Models\Conversation::create([
            'user_id' => auth()->id(),
            'title' => 'Controller Test',
            'status' => 'active',
        ]);
        echo "   Created new conversation (ID: " . $conversation->id . ")\n";
    }

    echo "   Testing with conversation ID: " . $conversation->id . "\n";

    // Set up route model binding simulation
    $request = \Illuminate\Http\Request::create(
        '/chat/' . $conversation->id . '/message',
        'POST',
        ['content' => 'Test from direct controller', 'use_rag' => 'false']
    );
    $request->setRouteResolver(function () use ($conversation) {
        $route = new \Illuminate\Routing\Route('POST', '/chat/{conversation}/message');
        $route->parameters = ['conversation' => $conversation->id];
        return $route;
    });

    echo "   Calling sendMessage method...\n";
    $response = $controller->sendMessage($request, $conversation);

    echo "   Response status: " . $response->getStatusCode() . "\n";
    echo "   Response body: " . $response->getContent() . "\n";

    $responseData = json_decode($response->getContent(), true);

    if ($responseData['success'] ?? false) {
        echo "   ✅ Controller returned success!\n";
        echo "   User message ID: " . ($responseData['user_message']['id'] ?? 'N/A') . "\n";
        echo "   Assistant message ID: " . ($responseData['assistant_message']['id'] ?? 'N/A') . "\n";
    } else {
        echo "   ❌ Controller returned error: " . ($responseData['error'] ?? 'Unknown') . "\n";
    }

} catch (Exception $e) {
    echo "   ❌ Controller test failed: " . $e->getMessage() . "\n";
    echo "   " . $e->getTraceAsString() . "\n";
}

echo "\n5. Testing API Key Configuration:\n";
try {
    $claudeService = app(\App\Services\ClaudeApiService::class);
    $apiKey = config('services.claude.api_key');

    if ($apiKey) {
        echo "   ✅ Claude API key is configured (length: " . strlen($apiKey) . ")\n";

        // Test a simple Claude call
        $testMessages = [
            ['role' => 'user', 'content' => 'What is 2 + 2?']
        ];

        $response = $claudeService->sendMessage($testMessages);
        $content = $claudeService->extractContent($response);

        echo "   ✅ Claude API call successful\n";
        echo "   Response: " . substr($content, 0, 100) . "...\n";
    } else {
        echo "   ❌ Claude API key NOT configured\n";
        echo "   Please set CLAUDE_API_KEY in your .env file\n";
    }
} catch (Exception $e) {
    echo "   ❌ Claude service error: " . $e->getMessage() . "\n";
}

echo "\n🏁 Test Summary:\n";
echo "If all tests pass above, the backend is working correctly.\n";
echo "The issue is likely in the frontend JavaScript or API request handling.\n\n";

echo "Next steps:\n";
echo "1. Install npm dependencies: npm install\n";
echo "2. Start development: composer run dev\n";
echo "3. Open browser DevTools when testing\n";
echo "4. Check Network tab for HTTP requests\n";
echo "5. Check Console tab for debug logs\n";