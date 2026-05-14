<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\ApiKeyController;
use App\Http\Controllers\Web\DashboardController;
use Dentro\Yalr\BaseRoute;

class WebDashboardRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->group(function (): void {
            $this->router->get('/dashboard', DashboardController::class)->name('dashboard');

            $this->router->get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
            $this->router->post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
            $this->router->delete('/api-keys/{id}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');
        });
    }
}
