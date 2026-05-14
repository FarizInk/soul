<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\AuthController;
use Dentro\Yalr\BaseRoute;

class ApiAuthRoute extends BaseRoute
{
    protected string $prefix = '/';

    public function register(): void
    {
        $this->router->post('login', [AuthController::class, 'login'])->name('api.login');

        $this->router->middleware('auth.orApiKey')->group(function (): void {
            $this->router->post('logout', [AuthController::class, 'logout'])->name('api.logout');
            $this->router->get('me', [AuthController::class, 'me'])->name('api.me');
        });
    }
}
