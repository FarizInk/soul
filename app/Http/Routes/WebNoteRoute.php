<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\NoteController;
use Dentro\Yalr\BaseRoute;

class WebNoteRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->prefix('notes')->group(function (): void {
            $this->router->get('/', [NoteController::class, 'index'])->name('notes.index');
            $this->router->post('/', [NoteController::class, 'store'])->name('notes.store');
            $this->router->get('/create', [NoteController::class, 'create'])->name('notes.create');
            $this->router->get('/{note}', [NoteController::class, 'show'])->name('notes.show');
            $this->router->put('/{note}', [NoteController::class, 'update'])->name('notes.update');
            $this->router->patch('/{note}/toggle-pin', [NoteController::class, 'togglePin'])->name('notes.toggle-pin');
            $this->router->post('/{note}/summarize', [NoteController::class, 'summarize'])->name('notes.summarize');
            $this->router->delete('/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
            $this->router->get('/{note}/edit', [NoteController::class, 'edit'])->name('notes.edit');
        });
    }
}
