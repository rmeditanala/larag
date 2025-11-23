<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 Documents Page Debug (With Auth)\n\n";

// Step 1: Force authentication for testing
if (!auth()->check()) {
    echo "❌ Not authenticated. Finding a user...\n";

    // Find or create a test user
    $user = \App\Models\User::first();
    if (!$user) {
        echo "❌ No users found in database\n";
        echo "Please register a user first at: http://127.0.0.1:8001/register\n";
        exit(1);
    }

    echo "✅ Found user: " . $user->email . "\n";
    echo "🔄 Logging in as this user...\n";
    auth()->login($user);
}

echo "✅ Current user: " . auth()->user()->email . " (ID: " . auth()->id() . ")\n";

// Step 2: Test DocumentController directly
echo "\n📄 Testing DocumentController...\n";

try {
    $controller = new \App\Http\Controllers\DocumentController();

    // Call the index method
    $response = $controller->index();

    echo "✅ DocumentController::index() executed successfully\n";
    echo "   Response type: " . get_class($response) . "\n";

    // Check if it's an Inertia response
    if (method_exists($response, 'props')) {
        $props = $response->props();
        echo "✅ Inertia response has " . count($props) . " props\n";
        echo "   Props keys: " . implode(', ', array_keys($props)) . "\n";

        if (isset($props['documents'])) {
            $docs = $props['documents'];
            echo "✅ Documents prop contains " . $docs->count() . " documents\n";
        }
    }

} catch (\Exception $e) {
    echo "❌ DocumentController failed: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}

// Step 3: Test the actual route
echo "\n🛣️ Testing route resolution...\n";

try {
    $request = \Illuminate\Http\Request::create('/documents', 'GET');
    $route = app('router')->getRoutes()->match($request);

    echo "✅ Route found: " . $route->getName() . "\n";
    echo "   Controller: " . $route->getActionName() . "\n";
    echo "   Middleware: " . implode(', ', $route->middleware()) . "\n";

} catch (\Exception $e) {
    echo "❌ Route resolution failed: " . $e->getMessage() . "\n";
}

// Step 4: Test complete request simulation
echo "\n🌐 Testing complete request simulation...\n";

try {
    // Simulate the request with proper middleware
    $request = \Illuminate\Http\Request::create('/documents', 'GET');

    // Make sure session is started
    if (!session()->isStarted()) {
        session()->start();
    }

    // Add user to session
    session()->put('web', auth()->user());

    // Get the response
    $response = app()->handle($request);

    echo "✅ Request handled successfully\n";
    echo "   Response status: " . $response->getStatusCode() . "\n";
    echo "   Response type: " . get_class($response) . "\n";

    // Check response content
    $content = $response->getContent();
    if ($content) {
        echo "   Content length: " . strlen($content) . " bytes\n";

        // Check if it looks like Inertia JSON
        $jsonStart = strpos($content, '{"component":');
        if ($jsonStart !== false) {
            echo "   ✅ Looks like Inertia JSON response\n";

            // Try to parse the JSON
            $jsonStr = substr($content, $jsonStart);
            $inertiaData = json_decode($jsonStr, true);

            if ($inertiaData) {
                echo "   ✅ JSON is valid\n";
                if (isset($inertiaData['component'])) {
                    echo "   Component: " . $inertiaData['component'] . "\n";
                }
                if (isset($inertiaData['props'])) {
                    echo "   Props count: " . count($inertiaData['props']) . "\n";
                }
            } else {
                echo "   ❌ JSON parsing failed: " . json_last_error_msg() . "\n";
            }
        } else {
            echo "   ❌ Doesn't look like Inertia JSON\n";
            echo "   First 200 chars: " . substr($content, 0, 200) . "...\n";
        }
    }

} catch (\Exception $e) {
    echo "❌ Request simulation failed: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}

echo "\n💡 Manual Testing Instructions:\n";
echo "1. Make sure you're fully logged in to the Laravel app\n";
echo "2. Check browser cookies for 'laravel_session'\n";
echo "3. Try in incognito mode (to rule out cookie issues)\n";
echo "4. Clear browser cache and cookies completely\n";
echo "5. Visit: http://127.0.0.1:8001/documents\n";
echo "6. Check browser Network tab - you should see a request to /documents\n";