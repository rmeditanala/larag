<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Set up a simple request simulation
$request = \Illuminate\Http\Request::create('/documents', 'GET');

// Try to simulate the DocumentsController@index method
echo "🧪 Testing Documents Controller\n\n";

try {
    // Check if user is authenticated
    if (!auth()->check()) {
        echo "❌ User not authenticated. Please login first.\n";
        echo "💡 To test properly:\n";
        echo "1. Login to your Laravel application\n";
        echo "2. Then visit /documents\n";
        exit(1);
    }

    echo "✅ User authenticated: " . auth()->user()->email . "\n";

    // Test the Document query that the controller uses
    $documents = \App\Models\Document::forUser(auth()->id())
        ->orderBy('created_at', 'desc')
        ->get();

    echo "✅ Query successful\n";
    echo "📄 User documents: " . $documents->count() . "\n";

    // Test Inertia rendering
    echo "\n🔄 Testing Inertia rendering...\n";

    $inertiaData = [
        'documents' => $documents,
    ];

    // Test if this can be encoded properly
    $jsonData = json_encode($inertiaData);

    if ($jsonData === false) {
        echo "❌ JSON encoding failed\n";
        echo "Error: " . json_last_error_msg() . "\n";
    } else {
        echo "✅ JSON encoding successful\n";
        echo "JSON length: " . strlen($jsonData) . " bytes\n";
    }

    // Test Inertia::render
    try {
        $response = \Inertia\Inertia::render('Documents/Index', $inertiaData);
        echo "✅ Inertia::render successful\n";
    } catch (\Exception $e) {
        echo "❌ Inertia::render failed: " . $e->getMessage() . "\n";
    }

    echo "\n💡 What to check:\n";
    echo "1. Make sure you're logged into your Laravel app\n";
    echo "2. Check browser DevTools Network tab when visiting /documents\n";
    echo "3. Look for any JavaScript errors in browser console\n";
    echo "4. Verify the Documents/Index.vue component exists\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}