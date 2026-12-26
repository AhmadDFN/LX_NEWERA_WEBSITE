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

    'discord' => [
        // Release hold: provider environment settings cannot enable Discord.
        'enabled' => false,
        'calendar_enabled' => env('DISCORD_CALENDAR_ENABLED', false),
        'calendar_webhook' => env('DISCORD_CALENDAR_WEBHOOK_URL'),
        'calendar_channel_id' => env('DISCORD_CALENDAR_CHANNEL_ID'),
        // Per-division scrim publication destinations; resolved server-side only.
        'scrims' => [
            'detonation' => [
                'channel_id' => env('DISCORD_SCRIM_DETONATION_CHANNEL_ID'),
                'webhook' => env('DISCORD_SCRIM_DETONATION_WEBHOOK_URL'),
            ],
            'warfare' => [
                'channel_id' => env('DISCORD_SCRIM_WARFARE_CHANNEL_ID'),
                'webhook' => env('DISCORD_SCRIM_WARFARE_WEBHOOK_URL'),
            ],
            'operation' => [
                'channel_id' => env('DISCORD_SCRIM_OPERATION_CHANNEL_ID'),
                'webhook' => env('DISCORD_SCRIM_OPERATION_WEBHOOK_URL'),
            ],
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
