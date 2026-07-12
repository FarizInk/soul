<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Middleware\OptionalAuth;
use Dentro\Yalr\BaseRoute;

class ApiNoteRoute extends BaseRoute
{
    public function register(): void
    {
        // Public notes (with optional auth for admin access)
        $this->router->middleware([OptionalAuth::class])->prefix('notes')->group(function (): void {
            $this->router->get('/', [NoteController::class, 'index'])->name('api.notes.index');
            $this->router->get('/{note}', [NoteController::class, 'show'])
                ->where('note', '^(?!deleted$)[^/]+$')
                ->name('api.notes.show');
        });

        // Protected notes
        $this->router->middleware('auth.orApiKey')->prefix('notes')->group(function (): void {
            $this->router->post('/check-link', [NoteController::class, 'checkLink'])->name('api.notes.check-link');
            $this->router->post('/', [NoteController::class, 'store'])->name('api.notes.store');
            $this->router->get('/deleted', [NoteController::class, 'deleted'])->name('api.notes.deleted');
            $this->router->put('/{note}', [NoteController::class, 'update'])->name('api.notes.update');
            $this->router->patch('/{note}', [NoteController::class, 'update'])->name('api.notes.patch');
            $this->router->patch('/{note}/toggle-pin', [NoteController::class, 'togglePin'])->name('api.notes.toggle-pin');
            $this->router->delete('/{note}', [NoteController::class, 'destroy'])->name('api.notes.destroy');
            $this->router->post('/{noteId}/restore', [NoteController::class, 'restore'])->name('api.notes.restore');
            $this->router->delete('/{noteId}/permanent', [NoteController::class, 'permanentDestroy'])->name('api.notes.permanentDestroy');
            $this->router->post('/{note}/regenerate-summarize', [NoteController::class, 'regenerateSummarize'])->name('api.notes.regenerate-summarize');
            $this->router->get('/{note}/files', [FileController::class, 'indexForNote'])->name('api.notes.files.index');
        });
    }
}
