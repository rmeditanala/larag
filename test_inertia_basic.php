<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Testing Basic Inertia Response\n\n";

try {
    // Test authentication first
    if (!auth()->check()) {
        echo "❌ User not authenticated\n";
        echo "This might be causing a redirect (HTML instead of JSON)\n";
        exit(1);
    }

    echo "✅ User authenticated: " . auth()->user()->email . "\n";

    // Test if we can get user documents
    echo "\n📄 Testing Document query...\n";
    $documents = \App\Models\Document::forUser(auth()->id())
        ->orderBy('created_at', 'desc')
        ->get();

    echo "✅ Query successful, found " . $documents->count() . " documents\n";

    // Test basic Inertia render
    echo "\n🔄 Testing Inertia render...\n";

    $testData = [
        'documents' => $documents,
    ];

    // Test if this creates a proper response
    try {
        $response = \Inertia\Inertia::render('Documents/Index', $testData);
        echo "✅ Inertia::render created response object\n";
        echo "   Response type: " . get_class($response) . "\n";
    } catch (\Exception $e) {
        echo "❌ Inertia::render failed: " . $e->getMessage() . "\n";
        echo "   This is likely the source of the JSON parsing error\n";
    }

    // Test JSON serialization of the data
    echo "\n📋 Testing JSON serialization...\n";
    $json = json_encode($testData);
    if ($json === false) {
        echo "❌ JSON encoding failed: " . json_last_error_msg() . "\n";
    } else {
        echo "✅ JSON encoding successful\n";
        echo "   JSON length: " . strlen($json) . " bytes\n";
        echo "   First 200 chars: " . substr($json, 0, 200) . "...\n";
    }

    // Test each document individually
    echo "\n🔍 Testing individual documents...\n";
    foreach ($documents as $index => $doc) {
        $docJson = json_encode($doc);
        if ($docJson === false) {
            echo "❌ Document {$index} failed JSON encoding: " . json_last_error_msg() . "\n";
            echo "   Document ID: {$doc->id}\n";
            echo "   Title: {$doc->title}\n";
        } else {
            echo "✅ Document {$index} (ID: {$doc->id}) OK\n";
        }

        // Only test first 3 documents
        if ($index >= 2) break;
    }

    echo "\n🌐 Manual test instructions:\n";
    echo "1. Make sure you're logged in to the Laravel app\n";
    echo "2. Visit: http://127.0.0.1:8001/documents\n";
    echo "3. Open browser DevTools Network tab\n";
    echo "4. Look at the document request response\n";
    echo "5. Check if it returns HTML (redirect) or JSON\n";

} catch (\Exception $e) {
    echo "❌ Critical error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}