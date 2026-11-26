<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\ShortLinkController;
use App\Http\Middleware\IsAdmin;
use Dentro\Yalr\BaseRoute;

class ApiShortLinkRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware(['auth.orApiKey', IsAdmin::class])->prefix('links')->group(function (): void {
            $this->router->get('/', [ShortLinkController::class, 'index'])->name('api.links.index');
            $this->router->post('/', [ShortLinkController::class, 'store'])->name('api.links.store');
            $this->router->get('/{shortLink}', [ShortLinkController::class, 'show'])->name('api.links.show');
            $this->router->put('/{shortLink}', [ShortLinkController::class, 'update'])->name('api.links.update');
            $this->router->patch('/{shortLink}', [ShortLinkController::class, 'update'])->name('api.links.patch');
            $this->router->delete('/{shortLink}', [ShortLinkController::class, 'destroy'])->name('api.links.destroy');
            $this->router->patch('/{shortLink}/toggle', [ShortLinkController::class, 'toggle'])->name('api.links.toggle');
            $this->router->get('/{shortLink}/stats', [ShortLinkController::class, 'stats'])->name('api.links.stats');
        });
    }
}
