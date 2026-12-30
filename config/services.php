<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'rankings' => [
        'source' => env('RANKINGS_SOURCE', 'goforfit'),
        'api_token' => env('RANKINGS_API_TOKEN'),
        'cisce_totals_url' => env('RANKINGS_CISCE_TOTALS_URL', 'https://active.cisce.org/api/school-indicator-totals'),
        'cisce_token' => env('RANKINGS_CISCE_TOKEN'),
        'minimum_results' => (int) env('RANKINGS_MINIMUM_RESULTS', 100),
        'cwsn_minimum_results' => (int) env('RANKINGS_CWSN_MINIMUM_RESULTS', 20),
    ],

    'cisce' => [
        'token' => env('CISCE_Bearer_TOKEN'),
        'base_url' => rtrim((string) env('CISCE_API_BASE_URL'), '/'),
    ],

];
