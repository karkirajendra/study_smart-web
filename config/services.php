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

    'forex' => [
        // Percent applied either side of the mid-market rate when NRB is unavailable.
        'fallback_spread' => (float) env('FOREX_FALLBACK_SPREAD', 0.5),

        // Escape hatch for hosts where php.ini cannot be edited and PHP has no
        // CA bundle, which makes every HTTPS call fail with "cURL error 60".
        // Point this at a real bundle (e.g. /etc/ssl/certs/ca-certificates.crt).
        // It must never be set to false — that would disable certificate
        // verification and let anyone on the path impersonate NRB.
        'ca_bundle' => env('FOREX_CA_BUNDLE'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
