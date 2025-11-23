<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Inertia Response Debug\n\n";

// Check if we can create a basic Inertia response
try {
    echo "1. Testing basic Inertia setup...\n";

    // Check required classes
    $requiredClasses = [
        'Inertia\\Inertia',
        'Inertia\\Response',
        'App\\Http\\Middleware\\HandleInertiaRequests',
    ];

    foreach ($requiredClasses as $class) {
        if (class_exists($class)) {
            echo "   ✅ {$class}\n";
        } else {
            echo "   ❌ {$class} - missing\n";
        }
    }

    echo "\n2. Testing Inertia::render...\n";

    try {
        $response = Inertia\Inertia::render('Welcome', [
            'test' => 'Hello World',
        ]);
        echo "   ✅ Inertia::render successful\n";

        // Test what kind of response object this is
        echo "   Response type: " . get_class($response) . "\n";

    } catch (\Exception $e) {
        echo "   ❌ Inertia::render failed: " . $e->getMessage() . "\n";
    }

    echo "\n3. Testing welcome route...\n";

    // Test if the welcome route exists
    $routes = app('router')->getRoutes();
    $welcomeRoute = $routes->match(app('request')->create('/', 'GET'));

    if ($welcomeRoute) {
        echo "   ✅ Welcome route found: " . $welcomeRoute->getName() . "\n";
        echo "   Controller: " . $welcomeRoute->getActionName() . "\n";
    } else {
        echo "   ❌ No welcome route found\n";
    }

    echo "\n4. Testing session...\n";

    if (session()->isStarted()) {
        echo "   ✅ Session started\n";
    } else {
        echo "   ❌ Session not started\n";
    }

    echo "\n5. Current configuration:\n";
    echo "   APP_DEBUG: " . (config('app.debug') ? 'true' : 'false') . "\n";
    echo "   APP_ENV: " . config('app.env') . "\n";

    echo "\n6. Testing a simple JSON response...\n";

    $testData = [
        'component' => 'Welcome',
        'props' => [
            'test' => 'Hello World',
        ],
        'url' => '/',
        'version' => null,
    ];

    $json = json_encode($testData);
    if ($json === false) {
        echo "   ❌ JSON encoding failed: " . json_last_error_msg() . "\n";
    } else {
        echo "   ✅ JSON encoding successful\n";
        echo "   JSON length: " . strlen($json) . " bytes\n";
    }

    echo "\n💡 To debug further:\n";
    echo "1. Clear browser cache and cookies\n";
    echo "2. Check browser Network tab for the initial page request\n";
    echo "3. Look at the actual response content (should be valid Inertia JSON)\n";
    echo "4. Check Laravel logs for any PHP errors\n\n";

} catch (\Exception $e) {
    echo "❌ Critical error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}