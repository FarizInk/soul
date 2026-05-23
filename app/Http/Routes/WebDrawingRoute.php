<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\DrawingController;
use Dentro\Yalr\BaseRoute;

class WebDrawingRoute extends BaseRoute
{
    public function register(): void
    {
        // Public share route — no auth required
        $this->router->get('/excalidraw/s/{drawing}', [DrawingController::class, 'show'])->name('excalidraw.share');

        // Authenticated routes
        $this->router->middleware('auth')->prefix('excalidraw')->group(function (): void {
            $this->router->get('/', [DrawingController::class, 'index'])->name('excalidraw.index');
            $this->router->get('/new', [DrawingController::class, 'create'])->name('excalidraw.new');
            $this->router->get('/{drawing}', [DrawingController::class, 'edit'])->name('excalidraw.edit');
        });
    }
}
