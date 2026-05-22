<?php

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
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    */

    'web' => [
        \App\Http\Routes\WebHomeRoute::class,
        \App\Http\Routes\WebFileShareRoute::class,
        \App\Http\Routes\WebDashboardRoute::class,
        \App\Http\Routes\WebNoteRoute::class,
        \App\Http\Routes\WebTagRoute::class,
        \App\Http\Routes\WebBackupRoute::class,
        \App\Http\Routes\WebSpotifyRoute::class,
        \App\Http\Routes\WebSummarizerRoute::class,
        \App\Http\Routes\WebFinanceRoute::class,
        \App\Http\Routes\WebTempUploadRoute::class,
        \App\Http\Routes\WebSettingsRoute::class,
        \App\Http\Routes\WebDrawingRoute::class,
        \App\Http\Routes\ApiDrawingRoute::class,
    ],

    'api' => [
        \App\Http\Routes\ApiHealthRoute::class,
        \App\Http\Routes\ApiAuthRoute::class,
        \App\Http\Routes\ApiSpotifyRoute::class,
        \App\Http\Routes\ApiTempUploadRoute::class,
        \App\Http\Routes\ApiNoteRoute::class,
        \App\Http\Routes\ApiFinanceRoute::class,
        \App\Http\Routes\ApiTagRoute::class,
        \App\Http\Routes\ApiFileRoute::class,
    ],
];
