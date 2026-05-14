<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\TagController;
use Dentro\Yalr\BaseRoute;

class WebTagRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->prefix('tags')->group(function (): void {
            $this->router->get('/', [TagController::class, 'index'])->name('tags.index');
            $this->router->post('/', [TagController::class, 'store'])->name('tags.store');
            $this->router->get('/create', [TagController::class, 'create'])->name('tags.create');
            $this->router->get('/{tag}', [TagController::class, 'show'])->name('tags.show');
            $this->router->put('/{tag}', [TagController::class, 'update'])->name('tags.update');
            $this->router->delete('/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
            $this->router->get('/{tag}/edit', [TagController::class, 'edit'])->name('tags.edit');
        });
    }
}
