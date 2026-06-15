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

    'google_ai' => [
        'key' => env('GOOGLE_AI_API_KEY'),
        'base_url' => env('GOOGLE_AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'model' => env('GOOGLE_AI_MODEL', 'gemini-2.0-flash'),
    ],

    'bluesmind' => [
        'key'            => env('MISTRAL_API_KEY'),
        'base_url'       => env('MISTRAL_BASE_URL', 'https://api.mistral.ai/v1'),
        'model'          => env('MISTRAL_MODEL', 'ministral-14b-2512'),
        'vision_model'   => env('MISTRAL_VISION_MODEL', 'pixtral-large-latest'),
        'fallback_model' => env('MISTRAL_FALLBACK_MODEL', 'mistral-small-latest'),
    ],

    'youtube' => [
        'key'                  => env('YOUTUBE_API_KEY'),
        'base_url'             => env('YOUTUBE_BASE_URL', 'https://www.googleapis.com/youtube/v3'),
        'max_results'          => env('YOUTUBE_MAX_RESULTS', 10),
        'max_duration_minutes' => env('YOUTUBE_MAX_DURATION_MINUTES', 25),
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

];
