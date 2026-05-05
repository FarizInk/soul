<?php

require __DIR__.'/settings.php';

use App\Http\Controllers\Web\FinanceController;
use App\Http\Controllers\Web\NoteController;
use App\Http\Controllers\Web\TagController;
use App\Http\Controllers\Web\TempUploadController;
use App\Http\Controllers\Web\FileShareController;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Test route - simple closure
Route::get('/test', function () {
    return response()->json(['message' => 'Test works!', 'auth' => auth()->check()]);
});

// Home route - explicitly without middleware
Route::get('/', function () {
    return Inertia\Inertia::render('Home');
})->name('home')->withoutMiddleware([\Illuminate\Auth\Middleware\Authenticate::class]);

// File share page (public, no auth required)
Route::get('/files/{code}', [FileShareController::class, 'show'])->name('files.share')->withoutMiddleware([\Illuminate\Auth\Middleware\Authenticate::class]);

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', \App\Http\Controllers\Web\DashboardController::class)->name('dashboard');

    // Notes routes
    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::get('/notes/create', [NoteController::class, 'create'])->name('notes.create');
    Route::get('/notes/{note}', [NoteController::class, 'show'])->name('notes.show');
    Route::put('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
    Route::get('/notes/{note}/edit', [NoteController::class, 'edit'])->name('notes.edit');

    // Tags routes
    Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
    Route::get('/tags/create', [TagController::class, 'create'])->name('tags.create');
    Route::get('/tags/{tag}', [TagController::class, 'show'])->name('tags.show');
    Route::put('/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
    Route::get('/tags/{tag}/edit', [TagController::class, 'edit'])->name('tags.edit');

    // Backups routes
    Route::get('/backups', [\App\Http\Controllers\Web\BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [\App\Http\Controllers\Web\BackupController::class, 'store'])->name('backups.store');
    Route::post('/backups/settings', [\App\Http\Controllers\Web\BackupController::class, 'settings'])->name('backups.settings');
    Route::get('/backups/{backup}/download', [\App\Http\Controllers\Web\BackupController::class, 'download'])->name('backups.download');
    Route::post('/backups/{backup}/restore', [\App\Http\Controllers\Web\BackupController::class, 'restore'])->name('backups.restore');
    Route::delete('/backups/{backup}', [\App\Http\Controllers\Web\BackupController::class, 'destroy'])->name('backups.destroy');

    // Spotify OAuth routes (admin only)
    Route::get('/spotify', \App\Http\Controllers\SpotifyController::class)->name('spotify');
    Route::post('/spotify/generate', [\App\Http\Controllers\SpotifyController::class, 'generate'])->name('spotify.generate');

    // Summarizer routes
    Route::get('/summarizer', [\App\Http\Controllers\Web\SummarizerController::class, 'index'])->name('summarizer.index');
    Route::post('/summarizer/summarize', [\App\Http\Controllers\Web\SummarizerController::class, 'summarize'])->name('summarizer.summarize');

    // Finance routes
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/finance', [FinanceController::class, 'store'])->name('finance.store');
    Route::get('/finance/create', [FinanceController::class, 'create'])->name('finance.create');
    Route::get('/finance/{transaction}', [FinanceController::class, 'show'])->name('finance.show');
    Route::put('/finance/{transaction}', [FinanceController::class, 'update'])->name('finance.update');
    Route::delete('/finance/{transaction}', [FinanceController::class, 'destroy'])->name('finance.destroy');
    Route::get('/finance/{transaction}/edit', [FinanceController::class, 'edit'])->name('finance.edit');

    // Temp Upload routes (admin only)
    Route::middleware(['App\Http\Middleware\IsAdmin'])->prefix('temp-upload')->group(function () {
        Route::get('/', [TempUploadController::class, 'index'])->name('temp-upload.index');
    });
});

// Spotify OAuth callback (public - Spotify redirects here without auth)
Route::get('/spotify/callback', [\App\Http\Controllers\SpotifyController::class, 'callback'])->name('spotify.callback');

// Route::get('/sse-stream', function (Request $request) {
//     $response = new StreamedResponse(function () {
//         while (true) {
//             // Echo required SSE format: "data: <message>\n\n"
//             echo "data: The time is " . now()->toDateTimeString() . "\n\n";

//             // Flush buffer to ensure data is sent immediately
//             ob_flush();
//             flush();

//             sleep(1); // Simulate work/interval

//             // Break if client disconnects
//             if (connection_aborted()) break;
//         }
//     });

//     $response->headers->set('Content-Type', 'text/event-stream');
//     $response->headers->set('Cache-Control', 'no-cache');
//     $response->headers->set('X-Accel-Buffering', 'no'); // Disable Nginx buffering
//     return $response;
// });

// Route::get('/octane-test', function () {
//     static $counter = 0;
//     $counter++;
//     return $counter;
// });
