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
    |--------------------------------------------------------------------------
    | SKIN ITG Smart Assistant (AI)
    |--------------------------------------------------------------------------
    | Mode default 'built_in' berjalan 100% lokal di PHP tanpa biaya API.
    | Dapat dihubungkan ke Ollama kampus (itg.ac.id), Gemini, atau OpenAI via .env.
    */
    'skin_ai' => [
        'provider' => env('SKIN_AI_PROVIDER', 'built_in'),
        'base_url' => env('SKIN_AI_BASE_URL', 'http://127.0.0.1:11434'),
        'model' => env('SKIN_AI_MODEL', 'qwen2.5:3b'),
        'api_key' => env('SKIN_AI_API_KEY'),
        'timeout' => (int) env('SKIN_AI_TIMEOUT', 15),
    ],

];
