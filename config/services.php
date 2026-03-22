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

    'odds_api' => [
        'key' => env('ODDS_API_KEY'),
        'base_url' => env('ODDS_API_URL', 'https://api.the-odds-api.com/v4/'),
        'default_sports' => [
            'basketball_nba',
            'americanfootball_nfl',
            'soccer_epl',
            'baseball_mlb',
            'rugbyleague_nrl',
            'boxing_boxing',
            'mma_mixed_martial_arts',
            'soccer_england_efl_cup',
            'soccer_fa_cup',
            'soccer_england_league1',
            'soccer_england_league2',
            'soccer_spain_la_liga',
            'soccer_spain_segunda_division',
            'soccer_uefa_champs_league',
            'soccer_italy_serie_a',
        ],
        'default_markets' => ['h2h'],
        'default_regions' => 'us,eu,uk',
        // Cache live scores longer to reduce API calls; override via env if needed.
        'scores_ttl' => env('ODDS_API_SCORES_TTL', 3600),
        'scores_limit' => env('ODDS_API_SCORES_LIMIT', 10),
    ],

    'watchlist' => [
        // Minimum edge (probability edge vs implied) to surface as value.
        'default_min_edge' => env('WATCHLIST_MIN_EDGE', 0.025),
        // Max watchlist entries per plan.
        'limits' => [
            'free' => 3,
            'pro' => 15,
            'elite' => 40,
        ],
        // Alert throttle window (minutes) to avoid spamming per selection.
        'alert_throttle_minutes' => env('WATCHLIST_ALERT_THROTTLE', 45),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'prices' => [
            'pro_monthly' => env('STRIPE_PRICE_PRO_MONTHLY'),
            'pro_annual' => env('STRIPE_PRICE_PRO_ANNUAL'),
            'elite_monthly' => env('STRIPE_PRICE_ELITE_MONTHLY'),
            'elite_annual' => env('STRIPE_PRICE_ELITE_ANNUAL'),
        ],
    ],

];
