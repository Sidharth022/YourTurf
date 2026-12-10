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

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID', ''),
        'key_secret' => env('RAZORPAY_KEY_SECRET', ''),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', ''),
        'mode' => env('RAZORPAY_MODE', 'test'),
    ],

    'location' => [
        'provider' => env('LOCATION_API_PROVIDER', 'builtin'), // builtin | countrystatecity | countriesnow | custom
        'api_key' => env('LOCATION_API_KEY', ''),
        'api_header' => env('LOCATION_API_HEADER', 'X-CSCAPI-KEY'),
        'states_url' => env('LOCATION_STATES_URL', ''),
        'cities_url' => env('LOCATION_CITIES_URL', ''),
        'country_code' => env('LOCATION_COUNTRY_CODE', 'IN'),
        'country_name' => env('LOCATION_COUNTRY_NAME', 'India'),
        'cache_hours' => (int) env('LOCATION_CACHE_HOURS', 24),
    ],

];
