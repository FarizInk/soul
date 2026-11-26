<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\ShortLinkController;
use App\Http\Middleware\IsAdmin;
use Dentro\Yalr\BaseRoute;

class WebShortLinkRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware(['auth', IsAdmin::class])->prefix('links')->group(function (): void {
            $this->router->get('/', [ShortLinkController::class, 'index'])->name('links.index');
            $this->router->post('/', [ShortLinkController::class, 'store'])->name('links.store');
            $this->router->put('/{shortLink}', [ShortLinkController::class, 'update'])->name('links.update');
            $this->router->patch('/{shortLink}/toggle', [ShortLinkController::class, 'toggle'])->name('links.toggle');
            $this->router->delete('/{shortLink}', [ShortLinkController::class, 'destroy'])->name('links.destroy');
        });
    }
}
