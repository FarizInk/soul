<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\FileShareController;
use Dentro\Yalr\BaseRoute;
use Illuminate\Auth\Middleware\Authenticate;

class WebFileShareRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->get('/files/{code}', [FileShareController::class, 'show'])
            ->name('files.share')
            ->withoutMiddleware([Authenticate::class]);
    }
}
