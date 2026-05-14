<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\HealthController;
use Dentro\Yalr\BaseRoute;

class ApiHealthRoute extends BaseRoute
{
    protected string $prefix = '/';

    public function register(): void
    {
        $this->router->get('health', HealthController::class)->name('api.health');
    }
}
