<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\DrawingController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\SpotifyController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TempUploadController;
use App\Http\Middleware\OptionalAuth;
use Illuminate\Support\Facades\Route;

// Public Health Check
Route::get('health', [HealthController::class, '__invoke'])->name('api.health');

// API Authentication Routes (public for login)
Route::post('login', [AuthController::class, 'login'])->name('api.login');

// Spotify Token Route (public - returns valid access token with auto-refresh)
Route::get('spotify/token', [SpotifyController::class, 'token'])->name('api.spotify.token');

// Temp Upload Routes (public - for file sharing with 24h expiry)
Route::prefix('temp-upload')->group(function () {
    Route::post('upload', [TempUploadController::class, 'upload'])->name('api.temp-upload.upload');
    Route::post('shortlink', [TempUploadController::class, 'createShortlink'])->name('api.temp-upload.shortlink.create');
    Route::get('shortlink/{code}', [TempUploadController::class, 'getShortlink'])->name('api.temp-upload.shortlink.get');
});

// Public Notes Routes (with optional auth for admin access)
Route::middleware([OptionalAuth::class])->prefix('notes')->group(function () {
    Route::get('/', [NoteController::class, 'index'])->name('api.notes.index');
    Route::get('/{note}', [NoteController::class, 'show'])
        ->where('note', '^(?!deleted$)[^/]+$')
        ->name('api.notes.show');
});

// Protected Routes (session auth OR API key)
Route::middleware('auth.orApiKey')->group(function () {
    // Notes Routes
    Route::prefix('notes')->group(function () {
        Route::post('/check-link', [NoteController::class, 'checkLink'])->name('api.notes.check-link');
        Route::post('/', [NoteController::class, 'store'])->name('api.notes.store');
        Route::get('/deleted', [NoteController::class, 'deleted'])->name('api.notes.deleted');
        Route::put('/{note}', [NoteController::class, 'update'])->name('api.notes.update');
        Route::patch('/{note}', [NoteController::class, 'update'])->name('api.notes.patch');
        Route::delete('/{note}', [NoteController::class, 'destroy'])->name('api.notes.destroy');
        Route::post('/{noteId}/restore', [NoteController::class, 'restore'])->name('api.notes.restore');
        Route::delete('/{noteId}/permanent', [NoteController::class, 'permanentDestroy'])->name('api.notes.permanentDestroy');
        Route::post('/{note}/regenerate-summarize', [NoteController::class, 'regenerateSummarize'])->name('api.notes.regenerate-summarize');
        Route::get('/{note}/files', [FileController::class, 'indexForNote'])->name('api.notes.files.index');
    });

    // Finance Routes
    Route::prefix('finance')->group(function () {
        Route::get('/transactions', [FinanceController::class, 'index'])->name('api.finance.transactions.index');
        Route::post('/transactions', [FinanceController::class, 'store'])->name('api.finance.transactions.store');
        Route::get('/transactions/deleted', [FinanceController::class, 'deleted'])->name('api.finance.transactions.deleted');
        Route::get('/transactions/{transaction}', [FinanceController::class, 'show'])->name('api.finance.transactions.show');
        Route::put('/transactions/{transaction}', [FinanceController::class, 'update'])->name('api.finance.transactions.update');
        Route::patch('/transactions/{transaction}', [FinanceController::class, 'update'])->name('api.finance.transactions.patch');
        Route::delete('/transactions/{transaction}', [FinanceController::class, 'destroy'])->name('api.finance.transactions.destroy');
        Route::post('/transactions/{transactionId}/restore', [FinanceController::class, 'restore'])->name('api.finance.transactions.restore');
        Route::get('/summary', [FinanceController::class, 'summary'])->name('api.finance.summary');
        Route::post('/recalculate', [FinanceController::class, 'recalculate'])->name('api.finance.recalculate');
    });

    // Tags Routes
    Route::name('api.tags.')->group(fn () => Route::apiResource('tags', TagController::class));

    // File Routes
    Route::prefix('files')->group(function () {
        Route::post('upload', [FileController::class, 'upload'])->name('api.files.upload');
        Route::get('/{file}', [FileController::class, 'show'])->name('api.files.show');
        Route::delete('/{file}', [FileController::class, 'destroy'])->name('api.files.destroy');
    });

    // Auth Routes
    Route::post('logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('me', [AuthController::class, 'me'])->name('api.me');

    // Drawings Routes
    Route::patch('drawings/{drawing}/toggle-public', [DrawingController::class, 'togglePublic'])->name('api.drawings.toggle-public');
    Route::apiResource('drawings', DrawingController::class);
});
