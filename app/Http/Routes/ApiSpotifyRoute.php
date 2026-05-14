<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\SpotifyController;
use Dentro\Yalr\BaseRoute;

class ApiSpotifyRoute extends BaseRoute
{
    protected string $prefix = '/';

    public function register(): void
    {
        $this->router->get('spotify/token', [SpotifyController::class, 'token'])->name('api.spotify.token');
    }
}
