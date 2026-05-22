<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\DrawingController;
use Dentro\Yalr\BaseRoute;

class WebDrawingRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->prefix('excalidraw')->group(function (): void {
            $this->router->get('/', [DrawingController::class, 'index'])->name('excalidraw.index');
            $this->router->get('/new', [DrawingController::class, 'create'])->name('excalidraw.new');
            $this->router->get('/{drawing}', [DrawingController::class, 'edit'])->name('excalidraw.edit');
        });
    }
}
