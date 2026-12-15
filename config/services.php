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

    /*
    | NASA Image and Video Library. Public, no API key needed.
    | Docs: https://images.nasa.gov/docs/images.nasa.gov_api_docs.pdf
    */
    'nasa' => [
        'base_url' => env('NASA_IMAGES_URL', 'https://images-api.nasa.gov'),
        'assets_url' => env('NASA_ASSETS_URL', 'https://images-assets.nasa.gov'),
        'timeout' => (int) env('NASA_TIMEOUT', 8),
        'page_size' => 12,
        // Search results: NASA adds photos rarely, so 6 hours is fresh enough
        // and keeps repeat visits instant.
        'list_ttl' => (int) env('NASA_LIST_TTL', 60 * 60 * 6),
        // A single photo's metadata practically never changes: 24 hours.
        'item_ttl' => (int) env('NASA_ITEM_TTL', 60 * 60 * 24),
        // After a failed call, skip the API for this long and serve fallbacks.
        'cooldown' => (int) env('NASA_COOLDOWN', 60),
    ],

];
