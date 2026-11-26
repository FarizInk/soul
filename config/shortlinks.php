<?php

return [

    /*
    | Public base for short links. Links are shared as "{base_url}/{slug}".
    | In production this is https://fariz.dev/s — a Cloudflare Redirect Rule
    | forwards fariz.dev/s/* to this app's /s/* (see docs/shortlinks-cloudflare.md).
    */
    'base_url' => env('SHORTLINK_BASE_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/s'),

    /*
    | Timezone used to group clicks into days in the analytics.
    */
    'timezone' => env('SHORTLINK_TIMEZONE', 'Asia/Jakarta'),

];
