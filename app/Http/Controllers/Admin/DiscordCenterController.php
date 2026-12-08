<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Throwable;

class DiscordCenterController
{
    public function __invoke()
    {
        $snowflake = static fn ($value): bool => is_string($value) && preg_match('/^[0-9]{17,20}$/D', $value) === 1;
        $key = config('izuna.public_key');
        $url = config('services.discord.calendar_webhook');
        $channel = config('izuna.channel_id');
        $calendarChannel = config('services.discord.calendar_channel_id');
        $sync = null;
        $schemaReady = false;

        try {
            $schemaReady = Schema::hasTable('calendar_events') && Schema::hasTable('calendar_discord_messages');
            if ($schemaReady) {
                $counts = DB::table('calendar_discord_messages')
                    ->selectRaw('state, COUNT(*) AS total')
                    ->whereIn('state', ['synced', 'retry', 'review', 'sending'])
                    ->groupBy('state')->pluck('total', 'state');
                $sync = [
                    'synced' => (int) ($counts['synced'] ?? 0),
                    'retry' => (int) ($counts['retry'] ?? 0),
                    'review' => (int) ($counts['review'] ?? 0),
                    'sending' => (int) ($counts['sending'] ?? 0),
                ];
            }
        } catch (Throwable) {
            $schemaReady = false;
        }

        return Inertia::render('admin/DiscordCenter', [
            'diagnostics' => [
                'enabled' => (bool) config('izuna.enabled'),
                'application_configured' => $snowflake(config('izuna.application_id')),
                'public_key_configured' => is_string($key) && preg_match('/^[a-fA-F0-9]{64}$/D', $key) === 1,
                'sodium_available' => function_exists('sodium_crypto_sign_verify_detached'),
                'guild_configured' => $snowflake(config('izuna.guild_id')),
                'channel_configured' => $snowflake($channel),
                'role_configured' => $snowflake(config('izuna.member_role_id')),
                'calendar_enabled' => (bool) config('services.discord.calendar_enabled'),
                'webhook_configured' => is_string($url) && preg_match('~^https://discord\.com/api/(?:v10/)?webhooks/[0-9]{17,20}/[A-Za-z0-9_-]{20,200}$~D', $url) === 1,
                'destination_aligned' => $snowflake($channel) && $snowflake($calendarChannel) && $channel === $calendarChannel,
                'schema_ready' => $schemaReady,
                'debug' => (bool) config('app.debug'),
            ],
            'sync' => $sync,
        ])->toResponse(request())->header('Cache-Control', 'no-store, private');
    }
}
