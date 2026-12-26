<?php

namespace App\Http\Controllers\Admin;

use App\Services\DiscordDestinations;
use App\Services\DiscordPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Throwable;

class DiscordCenterController
{
    public function __invoke(DiscordDestinations $resolver)
    {
        abort_unless(DiscordPolicy::enabled(), 404);

        $snowflake = static fn ($value): bool => is_string($value) && preg_match('/^[0-9]{17,20}$/D', $value) === 1;
        $key = config('izuna.public_key');
        $channel = config('izuna.channel_id');
        $roles = config('izuna.allowed_role_ids');
        $roleReady = is_array($roles) && $roles !== []
            && ! in_array(false, array_map($snowflake, $roles), true)
            && count($roles) === count(array_unique($roles));
        $enabled = (bool) config('services.discord.calendar_enabled');
        $routes = [];
        foreach (['general', ...DiscordDestinations::SLUGS] as $slug) {
            $general = $slug === 'general';
            $url = config($general ? 'services.discord.calendar_webhook' : "services.discord.scrims.$slug.webhook");
            $destination = config($general ? 'services.discord.calendar_channel_id' : "services.discord.scrims.$slug.channel_id");
            $routes[$slug] = [
                'channel_configured' => $snowflake($destination),
                'webhook_configured' => is_string($url) && preg_match('~^https://discord\.com/api/(?:v10/)?webhooks/[0-9]{17,20}/[A-Za-z0-9_-]{20,200}$~D', $url) === 1,
                'route_ready' => $enabled ? ($general ? $resolver->calendar() !== null : $resolver->scrim($slug) !== null) : null,
                'sync' => null,
            ];
        }

        $sync = null;
        $unclassified = null;
        $schemaReady = false;
        $empty = ['synced' => 0, 'retry' => 0, 'review' => 0, 'sending' => 0];
        try {
            $schemaReady = Schema::hasTable('calendar_events') && Schema::hasTable('calendar_discord_messages') && Schema::hasTable('divisions');
            if ($schemaReady) {
                $rows = DB::table('calendar_discord_messages as d')
                    ->join('calendar_events as e', 'e.id', '=', 'd.calendar_event_id')
                    ->leftJoin('divisions as v', 'v.id', '=', 'e.division_id')
                    ->selectRaw('e.category, v.slug, d.state, COUNT(*) AS total')
                    ->whereIn('d.state', array_keys($empty))
                    ->groupBy('e.category', 'v.slug', 'd.state')->get();
                $sync = $empty;
                $unclassified = $empty;
                foreach ($routes as $slug => $route) {
                    $routes[$slug]['sync'] = $empty;
                }
                foreach ($rows as $row) {
                    $slug = $row->category === 'scrim' ? $row->slug : 'general';
                    $total = (int) $row->total;
                    $sync[$row->state] += $total;
                    if (is_string($slug) && isset($routes[$slug]) && ($row->category !== 'scrim' || $slug !== 'general')) {
                        $routes[$slug]['sync'][$row->state] += $total;
                    } else {
                        $unclassified[$row->state] += $total;
                    }
                }
            }
        } catch (Throwable) {
            $schemaReady = false;
            $sync = null;
            $unclassified = null;
            foreach ($routes as $slug => $route) {
                $routes[$slug]['sync'] = null;
            }
        }

        return Inertia::render('admin/DiscordCenter', [
            'diagnostics' => [
                'enabled' => (bool) config('izuna.enabled'),
                'application_configured' => $snowflake(config('izuna.application_id')),
                'public_key_configured' => is_string($key) && preg_match('/^[a-fA-F0-9]{64}$/D', $key) === 1,
                'sodium_available' => function_exists('sodium_crypto_sign_verify_detached'),
                'guild_configured' => $snowflake(config('izuna.guild_id')),
                'channel_configured' => $snowflake($channel),
                'role_configured' => $roleReady,
                'calendar_enabled' => $enabled,
                'general_aligned' => $snowflake($channel) && $channel === config('services.discord.calendar_channel_id'),
                'schema_ready' => $schemaReady,
                'debug' => (bool) config('app.debug'),
            ],
            'destinations' => $routes,
            'sync' => $sync,
            'unclassified' => $unclassified,
        ])->toResponse(request())->header('Cache-Control', 'no-store, private');
    }
}
