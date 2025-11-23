<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 Minimal Test - What page is failing?\n\n";

// Check current URL/route
$currentPath = $_SERVER['REQUEST_URI'] ?? '/';
echo "Current path: {$currentPath}\n";

// Test if we can render a simple response
echo "\n1. Testing simple text response...\n";
echo "✅ PHP is working\n";

echo "\n2. Testing Inertia installation...\n";
if (class_exists('Inertia\Inertia')) {
    echo "✅ Inertia class exists\n";
} else {
    echo "❌ Inertia class missing\n";
}

echo "\n3. Testing Vue components existence...\n";
$vueFiles = [
    '/resources/js/pages/Welcome.vue',
    '/resources/js/pages/Dashboard.vue',
    '/resources/js/pages/Documents/Index.vue',
];

foreach ($vueFiles as $file) {
    $fullPath = __DIR__ . $file;
    if (file_exists($fullPath)) {
        echo "✅ {$file} exists\n";
    } else {
        echo "❌ {$file} missing\n";
    }
}

echo "\n4. What to do next:\n";
echo "- If you're visiting '/documents': The Documents component has import issues\n";
echo "- If you're visiting '/': The Welcome component has issues\n";
echo "- Try visiting '/dashboard' instead\n";
echo "- Check browser Network tab to see which page is failing\n";

echo "\n5. Quick test:\n";
echo "Visit these URLs to isolate the issue:\n";
echo "- http://127.0.0.1:8001/ (Welcome page)\n";
echo "- http://127.0.0.1:8001/dashboard (Dashboard page)\n";
echo "- http://127.0.0.1:8001/documents (Documents page)\n";

echo "\nThe page that shows the error is the one with the issue.\n";