<?php

namespace App\Http\Routes;

use App\Http\Controllers\ShortLinkRedirectController;
use Dentro\Yalr\BaseRoute;

/**
 * Public short link redirect. Lives in the middleware-free "edge" group so
 * anonymous visitors never get a session, cookie or CSRF token.
 * fariz.dev/s/* reaches this through a Cloudflare Redirect Rule.
 */
class EdgeShortLinkRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->get('/s/{slug}', ShortLinkRedirectController::class)
            ->where('slug', '[A-Za-z0-9-]{1,64}')
            ->name('shortlinks.redirect');
    }
}
