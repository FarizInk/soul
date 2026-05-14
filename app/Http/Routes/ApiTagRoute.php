<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\TagController;
use Dentro\Yalr\BaseRoute;

class ApiTagRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth.orApiKey')->group(function (): void {
            $this->router->apiResource('tags', TagController::class)->names('api.tags');
        });
    }
}
