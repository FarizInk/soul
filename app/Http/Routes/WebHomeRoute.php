<?php

namespace App\Http\Routes;

use Dentro\Yalr\BaseRoute;
use Illuminate\Auth\Middleware\Authenticate;
use Inertia\Inertia;

class WebHomeRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->get('/test', function () {
            return response()->json(['message' => 'Test works!', 'auth' => auth()->check()]);
        });

        $this->router->get('/', function () {
            return Inertia::render('Index');
        })->name('home')->withoutMiddleware([Authenticate::class]);
    }
}
