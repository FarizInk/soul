<?php

namespace App\Http\Routes;

use App\Http\Controllers\SpotifyController;
use Dentro\Yalr\BaseRoute;

class WebSpotifyRoute extends BaseRoute
{
    protected string $prefix = '/';

    public function register(): void
    {
        // Spotify OAuth callback (public - Spotify redirects here without auth)
        $this->router->get('/spotify/callback', [SpotifyController::class, 'callback'])->name('spotify.callback');

        // Protected spotify routes
        $this->router->middleware('auth')->group(function (): void {
            $this->router->get('/spotify', SpotifyController::class)->name('spotify');
            $this->router->post('/spotify/generate', [SpotifyController::class, 'generate'])->name('spotify.generate');
        });
    }
}
