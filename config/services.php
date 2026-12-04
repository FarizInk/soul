<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'spotify' => [
        'client_id' => env('SPOTIFY_CLIENT_ID'),
        'client_secret' => env('SPOTIFY_CLIENT_SECRET'),
        'redirect_uri' => env('SPOTIFY_REDIRECT_URI'),
        'scopes' => env('SPOTIFY_SCOPES', 'user-read-private,user-read-currently-playing,user-top-read,user-read-playback-state'),
    ],

    'ninerouter' => [
        'base_url' => env('NINEROUTER_URL'),
        'api_key' => env('NINEROUTER_KEY'),
        'llm_model' => env('NINEROUTER_LLM_MODEL', 'ollama/glm-5.3-flash'),
        // 9router web fetch provider (e.g. "fetch-combo"). Leave empty to skip
        // 9router for fetching; its Ollama fetch 502s and puts the whole Ollama
        // provider into cooldown, which then breaks the chat step too.
        'fetch_model' => env('NINEROUTER_FETCH_MODEL'),
    ],

    // Jina Reader, used directly (not via 9router) to turn a URL into text.
    // Works without an API key (rate-limited); a key only raises the limit.
    'jina' => [
        'reader_url' => env('JINA_READER_URL', 'https://r.jina.ai'),
        'api_key' => env('JINA_API_KEY'),
    ],

];
