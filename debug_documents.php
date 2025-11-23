<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Documents Page Debug\n\n";

try {
    // Check authentication
    echo "1. Authentication Status:\n";
    if (auth()->check()) {
        echo "   ✅ User authenticated: ID " . auth()->id() . "\n";
    } else {
        echo "   ❌ User not authenticated\n";
        echo "   Solution: Please login first\n";
        exit(1);
    }

    // Test database connection
    echo "\n2. Database Connection:\n";
    try {
        $documentCount = \App\Models\Document::count();
        echo "   ✅ Database connected\n";
        echo "   Total documents: {$documentCount}\n";
    } catch (\Exception $e) {
        echo "   ❌ Database error: " . $e->getMessage() . "\n";
    }

    // Test Document query
    echo "\n3. Document Query Test:\n";
    try {
        $documents = \App\Models\Document::forUser(auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        echo "   ✅ Query successful\n";
        echo "   User documents: {$documents->count()}\n";

        if ($documents->isNotEmpty()) {
            echo "   First document: " . $documents->first()->title . "\n";
        }

        // Test Inertia rendering data structure
        echo "\n4. Inertia Data Test:\n";
        $inertiaData = [
            'documents' => $documents,
        ];

        echo "   ✅ Data structure created\n";
        echo "   Data keys: " . implode(', ', array_keys($inertiaData)) . "\n";

        // Test JSON serialization
        $jsonData = json_encode($inertiaData);
        if ($jsonData === false) {
            echo "   ❌ JSON serialization failed\n";
        } else {
            echo "   ✅ JSON serialization successful\n";
            echo "   JSON size: " . strlen($jsonData) . " bytes\n";
        }

    } catch (\Exception $e) {
        echo "   ❌ Query error: " . $e->getMessage() . "\n";
        echo "   Stack: " . $e->getTraceAsString() . "\n";
    }

    // Check required classes
    echo "\n5. Required Classes:\n";
    $requiredClasses = [
        'App\\Models\\Document',
        'App\\Http\\Controllers\\DocumentController',
        'Inertia\\Inertia',
    ];

    foreach ($requiredClasses as $class) {
        if (class_exists($class)) {
            echo "   ✅ {$class}\n";
        } else {
            echo "   ❌ {$class} - missing\n";
        }
    }

    echo "\n6. Solutions:\n";
    echo "   If authentication failed: Login to your application first\n";
    echo "   If database failed: Check database configuration in .env\n";
    echo "   If JSON failed: Check document data for invalid characters\n";
    echo "   If classes missing: Run composer install\n\n";

    echo "🌐 To test the Documents page in browser:\n";
    echo "   1. Login to your Laravel application\n";
    echo "   2. Visit: /documents\n";
    echo "   3. Check browser console for specific errors\n";
    echo "   4. Check Network tab for failed requests\n";

} catch (\Exception $e) {
    echo "❌ Critical error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}