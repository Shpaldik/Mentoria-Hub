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

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'azure_openai' => [
        'endpoint' => env('AZURE_OPENAI_ENDPOINT'),
        'api_key' => env('AZURE_OPENAI_API_KEY', env('AZURE_OPENAI_KEY')),
        'model' => env('AZURE_OPENAI_MODEL', env('AZURE_OPENAI_DEPLOYMENT', 'gpt-5.5')),
        'responses_path' => env('AZURE_OPENAI_RESPONSES_PATH', '/openai/v1/responses'),
        'api_version' => env('AZURE_OPENAI_API_VERSION'),
        'timeout' => (int) env('AZURE_OPENAI_TIMEOUT', 60),
    ],

    'image_generation' => [
        'provider' => env('IMAGE_GEN_PROVIDER', 'azure_openai'),
        'endpoint' => env('IMAGE_GEN_ENDPOINT'),
        'api_key' => env('IMAGE_GEN_API_KEY', env('AZURE_OPENAI_API_KEY', env('AZURE_OPENAI_KEY'))),
        'model' => env('IMAGE_GEN_MODEL', 'gpt-image-2'),
        'fallback_models' => array_values(array_filter(array_map('trim', explode(',', env('IMAGE_GEN_FALLBACK_MODELS', 'gpt-image-2-2026-04-21,gpt-image-1.5-2025-12-16,gpt-image-1-2025-04-15,MAI-Image-2.5-2026-06-02,MAI-Image-2.5-Flash-2026-06-02'))))),
        'size' => env('IMAGE_GEN_SIZE', '1536x864'),
        'timeout' => (int) env('IMAGE_GEN_TIMEOUT', 90),
    ],

    'opportunity_news' => [
        'ttl_minutes' => (int) env('OPPORTUNITY_NEWS_TTL', 120),
        'limit' => (int) env('OPPORTUNITY_NEWS_LIMIT', 4),
        'fallback_image' => env('OPPORTUNITY_NEWS_FALLBACK_IMAGE', 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=1200&q=80'),
        'fallback_images' => array_values(array_filter(array_map('trim', explode('|', env(
            'OPPORTUNITY_NEWS_FALLBACK_IMAGES',
            'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=1200&q=80|https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1200&q=80|https://images.unsplash.com/photo-1517976487492-5750f3195933?auto=format&fit=crop&w=1200&q=80|https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1200&q=80|https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80|https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1200&q=80'
        ))))),
        'feeds' => array_values(array_filter(array_map('trim', explode(',', env(
            'OPPORTUNITY_NEWS_FEEDS',
            'https://www.nasa.gov/learning-resources/feed/,https://www.nasa.gov/technology/feed/'
        ))))),
    ],

];
