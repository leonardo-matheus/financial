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
        'token' => env('POSTMARK_TOKEN'),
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

    'pluggy_bridge' => [
        'api_base'      => env('PLUGGY_BRIDGE_API_BASE', 'https://my-api.pluggy.ai'),
        'timeout'       => (int) env('PLUGGY_BRIDGE_REQUEST_TIMEOUT', 15),
        'tx_days_back'  => (int) env('PLUGGY_BRIDGE_TX_DAYS_BACK', 30),
    ],

    'pluggy_renew' => [
        'imap' => [
            'host'            => env('PLUGGY_RENEW_IMAP_HOST'),
            'port'            => (int) env('PLUGGY_RENEW_IMAP_PORT', 993),
            'user'            => env('PLUGGY_RENEW_IMAP_USER'),
            'password'        => env('PLUGGY_RENEW_IMAP_PASSWORD'),
            'tls'             => (bool) env('PLUGGY_RENEW_IMAP_TLS', true),
            'timeout_seconds' => (int) env('PLUGGY_RENEW_IMAP_TIMEOUT_SECONDS', 60),
        ],
        'auth0' => [
            'tenant'     => env('PLUGGY_RENEW_AUTH0_TENANT', 'my-pluggy.us.auth0.com'),
            'client_id'  => env('PLUGGY_RENEW_AUTH0_CLIENT_ID'),
            'connection' => env('PLUGGY_RENEW_AUTH0_CONNECTION', 'email'),
            'audience'   => env('PLUGGY_RENEW_AUTH0_AUDIENCE', 'https://my-api.pluggy.ai'),
        ],
        'portal_base' => env('PLUGGY_RENEW_PORTAL_BASE', 'https://meu.pluggy.ai'),
        'watch' => [
            'interval_seconds'     => (int) env('PLUGGY_RENEW_WATCH_INTERVAL_SECONDS', 300),
            'threshold_minutes'    => (int) env('PLUGGY_RENEW_THRESHOLD_MINUTES', 120),
            'min_interval_seconds' => (int) env('PLUGGY_RENEW_MIN_INTERVAL_SECONDS', 180),
        ],
    ],

];
