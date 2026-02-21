<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\SpotifyController;
use App\Http\Controllers\Api\FileController;
use App\Http\Middleware\OptionalAuth;

// Public Health Check
Route::get('health', [HealthController::class, '__invoke'])->name('api.health');

// API Authentication Routes (public for login)
Route::post('login', [AuthController::class, 'login'])->name('api.login');

// Spotify OAuth Routes (public endpoints)
Route::prefix('spotify')->group(function () {
    Route::get('scopes', [SpotifyController::class, 'scopes'])->name('api.spotify.scopes');
    Route::get('token', [SpotifyController::class, 'token'])->name('api.spotify.token');
    Route::post('generate', [SpotifyController::class, 'generate'])->name('api.spotify.generate');
    Route::get('callback', [SpotifyController::class, 'callback'])->name('api.spotify.callback');
});

// Public Notes Routes (with optional auth for admin access)
Route::middleware([OptionalAuth::class])->prefix('notes')->group(function () {
    Route::get('/', [NoteController::class, 'index'])->name('api.notes.index');
    Route::get('/{note}', [NoteController::class, 'show'])
        ->where('note', '^(?!deleted$)[^/]+$')
        ->name('api.notes.show');
});

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    // Notes Routes with additional endpoints
    Route::prefix('notes')->group(function () {
        Route::post('/', [NoteController::class, 'store'])->name('api.notes.store');
        Route::get('/deleted', [NoteController::class, 'deleted'])->name('api.notes.deleted');
        Route::put('/{note}', [NoteController::class, 'update'])->name('api.notes.update');
        Route::patch('/{note}', [NoteController::class, 'update'])->name('api.notes.patch');
        Route::delete('/{note}', [NoteController::class, 'destroy'])->name('api.notes.destroy');
        Route::post('/{noteId}/restore', [NoteController::class, 'restore'])->name('api.notes.restore');
        Route::delete('/{noteId}/permanent', [NoteController::class, 'permanentDestroy'])->name('api.notes.permanentDestroy');
        Route::get('/{note}/files', [FileController::class, 'indexForNote'])->name('api.notes.files.index');
    });

    // Tags Routes
    Route::name('api.tags.')->group(fn () => Route::apiResource('tags', TagController::class));

    // Events Routes
    Route::name('api.events.')->group(fn () => Route::apiResource('events', EventController::class));

    // File Routes
    Route::prefix('files')->group(function () {
        Route::post('upload', [FileController::class, 'upload'])->name('api.files.upload');
        Route::get('/{file}', [FileController::class, 'show'])->name('api.files.show');
        Route::delete('/{file}', [FileController::class, 'destroy'])->name('api.files.destroy');
    });

    // Auth Routes
    Route::post('logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('me', [AuthController::class, 'me'])->name('api.me');

    // Spotify Protected Routes
    Route::prefix('spotify')->group(function () {
        Route::get('refresh', [SpotifyController::class, 'refresh'])->name('api.spotify.refresh');
        Route::get('profile', [SpotifyController::class, 'profile'])->name('api.spotify.profile');
    });
});
