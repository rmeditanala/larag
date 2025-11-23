<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DocumentController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Chat Routes
Route::middleware(['auth', 'verified'])->prefix('chat')->name('chat.')->group(function () {
    Route::get('/', [ChatController::class, 'index'])->name('index');
    Route::get('/create', [ChatController::class, 'create'])->name('create');
    Route::post('/', [ChatController::class, 'store'])->name('store');
    Route::get('/{conversation}', [ChatController::class, 'show'])->name('show');
    Route::post('/{conversation}/message', [ChatController::class, 'sendMessage'])->name('send-message');
    Route::delete('/{conversation}', [ChatController::class, 'destroy'])->name('destroy');
    Route::post('/{conversation}/archive', [ChatController::class, 'archive'])->name('archive');
    Route::get('/suggestions', [ChatController::class, 'suggestions'])->name('suggestions');
Route::get('/rag-status', [ChatController::class, 'ragStatus'])->name('rag-status');
});

// Document Routes
Route::middleware(['auth', 'verified'])->prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('index');
    Route::post('/', [DocumentController::class, 'store'])->name('store');
    Route::get('/supported-types', [DocumentController::class, 'supportedTypes'])->name('supported-types');
    Route::get('/{document}', [DocumentController::class, 'show'])->name('show');
    Route::put('/{document}', [DocumentController::class, 'update'])->name('update');
    Route::delete('/{document}', [DocumentController::class, 'destroy'])->name('destroy');
    Route::get('/{document}/status', [DocumentController::class, 'status'])->name('status');
});

// ULTRA SIMPLE TEST ROUTE
Route::get('/simple-test', function () {
    return response()->json([
        'message' => 'Laravel is working!',
        'timestamp' => now(),
    ]);
});

// MINIMAL INERTIA TEST
Route::get('/inertia-test', function () {
    return Inertia::render('Test', [
        'message' => 'Inertia is working!',
    ]);
});

// Test Documents route (no auth required for debugging)
Route::get('/test-documents', function () {
    try {
        return response()->json([
            'step' => 'Starting document test',
            'timestamp' => now(),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }
});

// Debug routes for testing
Route::middleware(['auth', 'verified'])->prefix('debug')->name('debug.')->group(function () {
    Route::get('/conversation/{id}', [\App\Http\Controllers\DebugController::class, 'testConversation']);
    Route::post('/message/{conversation}', [\App\Http\Controllers\DebugController::class, 'testMessage']);
});

require __DIR__.'/settings.php';