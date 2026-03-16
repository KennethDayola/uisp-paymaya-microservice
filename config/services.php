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

    'uisp' => [
        'baseUrl' => env('UISP_BASE_URL'),
        'apikey'=> env('UISP_AUTHORIZATION_KEY'),
    ],

    'jwt' => [
        'secret' => env('MICROSERVICE_JWT_SECRET_KEY'),
        'algo'   => env('MICROSERVICE_ALGO_KEY', 'HS256'),
    ],

    'paymaya' => [
        'base_url'   => env('PAYMAYA_BASE_URL', 'https://pg-sandbox.paymaya.com'),
        'public_key' => env('PAYMAYA_PUBLIC_KEY'),
        'secret_key' => env('PAYMAYA_SECRET_KEY'), 
    ],
];
