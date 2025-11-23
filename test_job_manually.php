<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 Manual Job Testing\n\n";

// Test 1: Check if we can create and process a job manually
echo "1. Testing document job manually:\n";

try {
    // Get a document to test with
    $document = \App\Models\Document::first();

    if (!$document) {
        echo "   ❌ No documents found. Upload a document first.\n";
        exit(1);
    }

    echo "   ✅ Found document: " . $document->title . " (Status: " . $document->status . ")\n";

    // Create job instance
    $job = new \App\Jobs\ProcessDocumentUpload($document);
    echo "   ✅ Created job instance\n";

    // Try to process the job synchronously
    echo "   🔄 Processing job manually...\n";
    $job->handle();

    echo "   ✅ Job completed successfully!\n";

    // Check the document status
    $document->refresh();
    echo "   📄 New document status: " . $document->status . "\n";

    // Check if chunks were created
    $chunkCount = $document->chunks()->count();
    echo "   📦 Chunks created: " . $chunkCount . "\n";

} catch (\Exception $e) {
    echo "   ❌ Job failed: " . $e->getMessage() . "\n";
    echo "   Stack trace:\n   " . $e->getTraceAsString() . "\n";
}

echo "\n2. Queue Configuration Check:\n";
echo "   Queue driver: " . config('queue.default') . "\n";
echo "   Failed jobs table: " . (\Schema::hasTable('failed_jobs') ? '✅ exists' : '❌ missing') . "\n";
echo "   Jobs table: " . (\Schema::hasTable('jobs') ? '✅ exists' : '❌ missing') . "\n";

echo "\n3. Next Steps:\n";
echo "   - If manual job works: Run 'php artisan queue:work' to process queued jobs\n";
echo "   - If manual job fails: Check ProcessDocumentUpload job implementation\n";
echo "   - Check logs: tail -f storage/logs/laravel.log\n";