<?php

use App\Http\Routes\ApiAuthRoute;
use App\Http\Routes\ApiDrawingRoute;
use App\Http\Routes\ApiFileRoute;
use App\Http\Routes\ApiFinanceRoute;
use App\Http\Routes\ApiHealthRoute;
use App\Http\Routes\ApiNoteRoute;
use App\Http\Routes\ApiShortLinkRoute;
use App\Http\Routes\ApiSpotifyRoute;
use App\Http\Routes\ApiTagRoute;
use App\Http\Routes\ApiTempUploadRoute;
use App\Http\Routes\EdgeShortLinkRoute;
use App\Http\Routes\WebBackupRoute;
use App\Http\Routes\WebDashboardRoute;
use App\Http\Routes\WebDrawingRoute;
use App\Http\Routes\WebFileShareRoute;
use App\Http\Routes\WebFinanceRoute;
use App\Http\Routes\WebHomeRoute;
use App\Http\Routes\WebNoteRoute;
use App\Http\Routes\WebSearchRoute;
use App\Http\Routes\WebSettingsRoute;
use App\Http\Routes\WebShortLinkRoute;
use App\Http\Routes\WebSpotifyRoute;
use App\Http\Routes\WebSummarizerRoute;
use App\Http\Routes\WebTagRoute;
use App\Http\Routes\WebTempUploadRoute;

return [

    /*
    |--------------------------------------------------------------------------
    | Injects Configuration
    |--------------------------------------------------------------------------
    | Specify directories to scan for controller auto-injection
    | Keys correspond to route groups where controllers should be injected
    | Values are arrays of directory paths to scan for controllers
    */

    'injects' => [
        'web' => [],
        'api' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloads
    |--------------------------------------------------------------------------
    | String of class name that instance of \Dentro\Yalr\Contracts\Bindable
    | Preloads will always been called even when laravel routes has been cached.
    | It is the best place to put Rate Limiter and route binding related code.
    */

    'preloads' => [
        //
    ],

    /*
    |--------------------------------------------------------------------------
    | Router group settings
    |--------------------------------------------------------------------------
    */

    'groups' => [
        'web' => [
            'middleware' => 'web',
            'prefix' => '',
        ],
        'api' => [
            'middleware' => 'api',
            'prefix' => 'api',
        ],
        // No middleware group: public endpoints that must stay stateless (no session/cookies).
        'edge' => [
            'middleware' => [],
            'prefix' => '',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    */

    'web' => [
        WebHomeRoute::class,
        WebFileShareRoute::class,
        WebDashboardRoute::class,
        WebNoteRoute::class,
        WebSearchRoute::class,
        WebTagRoute::class,
        WebBackupRoute::class,
        WebSpotifyRoute::class,
        WebSummarizerRoute::class,
        WebFinanceRoute::class,
        WebTempUploadRoute::class,
        WebShortLinkRoute::class,
        WebSettingsRoute::class,
        WebDrawingRoute::class,
        ApiDrawingRoute::class,
    ],

    'api' => [
        ApiHealthRoute::class,
        ApiAuthRoute::class,
        ApiSpotifyRoute::class,
        ApiTempUploadRoute::class,
        ApiNoteRoute::class,
        ApiFinanceRoute::class,
        ApiTagRoute::class,
        ApiFileRoute::class,
        ApiShortLinkRoute::class,
    ],

    'edge' => [
        EdgeShortLinkRoute::class,
    ],
];
