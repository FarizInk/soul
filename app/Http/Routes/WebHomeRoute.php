<?php

namespace App\Http\Routes;

use Dentro\Yalr\BaseRoute;
use Inertia\Inertia;

class WebHomeRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->get('/test', function () {
            return response()->json(['message' => 'Test works!', 'auth' => auth()->check()]);
        });

        $this->router->get('/', function () {
            return Inertia::render('Home');
        })->name('home')->withoutMiddleware([\Illuminate\Auth\Middleware\Authenticate::class]);
    }
}
