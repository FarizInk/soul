<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\SearchController;
use Dentro\Yalr\BaseRoute;

class WebSearchRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->get('/search', SearchController::class)->name('search');
    }
}
