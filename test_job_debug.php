<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Job Processing Debug\n\n";

// Check if there are pending jobs
echo "1. Pending Jobs:\n";
$jobs = \DB::table('jobs')->get();
foreach ($jobs as $job) {
    echo "   Job ID: {$job->id}\n";
    echo "   Queue: {$job->queue}\n";
    echo "   Created: {$job->created_at}\n";
    echo "   Payload: " . substr($job->job, 0, 100) . "...\n\n";
}

// Get latest document
echo "2. Latest Document:\n";
$document = \App\Models\Document::latest()->first();
if ($document) {
    echo "   Title: {$document->title}\n";
    echo "   Status: {$document->status}\n";
    echo "   MIME Type: {$document->mime_type}\n";
    echo "   File Path: {$document->path}\n";
    echo "   File Size: {$document->size} bytes\n\n";

    // Check if file exists
    if (\Storage::exists($document->path)) {
        echo "   ✅ File exists in storage\n\n";

        // Test content extraction
        try {
            $job = new \App\Jobs\ProcessDocumentUpload($document);
            echo "   Testing content extraction...\n";

            // Use reflection to test private method
            $reflection = new ReflectionClass($job);
            $method = $reflection->getMethod('extractTextContent');
            $method->setAccessible(true);

            $content = $method->invoke($job);
            echo "   ✅ Content length: " . strlen($content) . " characters\n";
            echo "   📄 Content preview: " . substr($content, 0, 200) . "...\n\n";

        } catch (\Exception $e) {
            echo "   ❌ Content extraction failed: " . $e->getMessage() . "\n\n";
        }

    } else {
        echo "   ❌ File NOT found in storage\n\n";
    }
} else {
    echo "   No documents found\n\n";
}

echo "3. Queue Worker Instructions:\n";
echo "   For document-processing queue:\n";
echo "   php artisan queue:work --queue=document-processing\n\n";
echo "   For all queues:\n";
echo "   php artisan queue:work --queue=default,document-processing\n\n";
echo "   For all queues (wildcard):\n";
echo "   php artisan queue:work --queue=*\n\n";

echo "4. Quick Fix:\n";
echo "   Stop your current queue worker (Ctrl+C)\n";
echo "   Then run: php artisan queue:work --queue=document-processing\n\n";