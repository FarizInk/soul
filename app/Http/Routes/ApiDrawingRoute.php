<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\DrawingController;
use Dentro\Yalr\BaseRoute;

class ApiDrawingRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware(['web', 'auth'])->prefix('api/drawings')->group(function (): void {
            $this->router->get('/', [DrawingController::class, 'index'])->name('api.drawings.index');
            $this->router->post('/', [DrawingController::class, 'store'])->name('api.drawings.store');
            $this->router->get('/{drawing}', [DrawingController::class, 'show'])->name('api.drawings.show');
            $this->router->put('/{drawing}', [DrawingController::class, 'update'])->name('api.drawings.update');
            $this->router->delete('/{drawing}', [DrawingController::class, 'destroy'])->name('api.drawings.destroy');
            $this->router->patch('/{drawing}/toggle-public', [DrawingController::class, 'togglePublic'])->name('api.drawings.toggle-public');
        });
    }
}
