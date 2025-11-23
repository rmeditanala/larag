<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Queue & Job Debug Information\n\n";

// 1. Check Queue Configuration
echo "1. Queue Configuration:\n";
$queueConnection = config('queue.default');
echo "   Queue Connection: " . $queueConnection . "\n";

// 2. Check if queue tables exist
echo "\n2. Queue Database Tables:\n";
try {
    $tables = \DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name LIKE '%queue%' OR name LIKE '%job%'");
    foreach ($tables as $table) {
        echo "   ✅ Found table: " . $table->name . "\n";
    }
    if (empty($tables)) {
        echo "   ❌ No queue tables found. Run: php artisan queue:table && php artisan migrate\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error checking queue tables: " . $e->getMessage() . "\n";
}

// 3. Check for failed jobs
echo "\n3. Failed Jobs:\n";
try {
    $failedJobs = \DB::table('failed_jobs')->count();
    echo "   Failed jobs count: " . $failedJobs . "\n";

    if ($failedJobs > 0) {
        $recentFailures = \DB::table('failed_jobs')->latest()->limit(3)->get();
        echo "   Recent failures:\n";
        foreach ($recentFailures as $failure) {
            echo "   - " . $failure->queue . " at " . $failure->failed_at . "\n";
            echo "     Exception: " . $failure->exception . "\n\n";
        }
    }
} catch (Exception $e) {
    echo "   No failed jobs table or error: " . $e->getMessage() . "\n";
}

// 4. Check for pending jobs
echo "\n4. Pending Jobs:\n";
try {
    $pendingJobs = \DB::table('jobs')->count();
    echo "   Pending jobs count: " . $pendingJobs . "\n";

    if ($pendingJobs > 0) {
        $recentJobs = \DB::table('jobs')->latest()->limit(3)->get();
        echo "   Recent jobs:\n";
        foreach ($recentJobs as $job) {
            echo "   - Job ID: " . $job->id . " on queue: " . $job->queue . "\n";
            echo "     Created: " . $job->created_at . "\n\n";
        }
    }
} catch (Exception $e) {
    echo "   No jobs table or error: " . $e->getMessage() . "\n";
}

// 5. Check documents and their status
echo "\n5. Document Processing Status:\n";
try {
    $documents = \App\Models\Document::with('chunks')->get();

    foreach ($documents as $doc) {
        echo "   Document: " . $doc->title . " (ID: " . $doc->id . ")\n";
        echo "   Status: " . $doc->status . "\n";
        echo "   Chunks: " . $doc->chunks->count() . "\n";
        echo "   Created: " . $doc->created_at . "\n\n";
    }

    if ($documents->isEmpty()) {
        echo "   No documents found. Upload one first!\n";
    }
} catch (Exception $e) {
    echo "   Error checking documents: " . $e->getMessage() . "\n";
}

// 6. Test queue functionality
echo "\n6. Queue Worker Test:\n";
echo "   To start processing jobs manually, run:\n";
echo "   php artisan queue:work --timeout=60\n\n";

echo "💡 Quick Tips:\n";
echo "- If pending jobs exist but aren't processing, start the queue worker\n";
echo "- Check Laravel logs: tail -f storage/logs/laravel.log\n";
echo "- Use database queue driver for development\n";
echo "- Redis is better for production\n\n";

echo "🔧 Commands to try:\n";
echo "php artisan queue:table              # Create queue table migration\n";
echo "php artisan migrate                  # Run migrations\n";
echo "php artisan queue:work               # Start processing jobs\n";
echo "php artisan queue:failed             # View failed jobs\n";
echo "php artisan queue:retry              # Retry failed jobs\n\n";