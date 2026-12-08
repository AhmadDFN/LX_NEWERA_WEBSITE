<?php

namespace App\Http\Controllers\Discord;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InteractionController
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = config('izuna.public_key');
        $application = config('izuna.application_id');
        if (! config('izuna.enabled') || ! function_exists('sodium_crypto_sign_verify_detached')
            || ! is_string($key) || ! preg_match('/^[a-fA-F0-9]{64}$/D', $key)
            || ! $this->snowflake($application)) {
            return response()->json(['error' => 'unavailable'], 503);
        }

        $body = $request->getContent();
        $signature = $request->header('X-Signature-Ed25519');
        $timestamp = $request->header('X-Signature-Timestamp');
        if (strlen($body) > 65536 || ! is_string($signature) || ! preg_match('/^[a-fA-F0-9]{128}$/D', $signature)
            || ! is_string($timestamp) || ! preg_match('/^[0-9]{10}$/D', $timestamp)
            || abs(now()->timestamp - (int) $timestamp) > 300
            || ! sodium_crypto_sign_verify_detached(hex2bin($signature), $timestamp.$body, hex2bin($key))) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        $payload = json_decode($body, true, 32);
        if (! is_array($payload) || ($payload['application_id'] ?? null) !== $application) {
            return response()->json(['error' => 'invalid_interaction'], 400);
        }
        if (($payload['type'] ?? null) === 1) {
            return response()->json(['type' => 1]);
        }
        if (($payload['type'] ?? null) !== 2) {
            return response()->json(['error' => 'unsupported_interaction'], 400);
        }

        $guild = config('izuna.guild_id');
        $channel = config('izuna.channel_id');
        $role = config('izuna.member_role_id');
        $roles = data_get($payload, 'member.roles');
        if (! $this->snowflake($guild) || ! $this->snowflake($channel) || ! $this->snowflake($role)
            || ($payload['guild_id'] ?? null) !== $guild || ($payload['channel_id'] ?? null) !== $channel
            || ! is_array($roles) || ! in_array($role, $roles, true)) {
            return $this->reply('Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.');
        }

        $name = data_get($payload, 'data.name');
        if (data_get($payload, 'data.type') !== 1 || ! is_string($name)) {
            return $this->reply('Perintah tidak didukung.');
        }

        return match ($name) {
            'help' => $this->reply('iZuna LX: /schedule, /today, /scrim, /nextscrim, /calendar, /help.'),
            'calendar' => $this->reply('Buka kalender LX: https://luxuryelite.web.id/calendar'),
            'schedule', 'today', 'scrim', 'nextscrim' => $this->reply($this->schedule($name, $channel)),
            default => $this->reply('Perintah tidak dikenal. Gunakan /help.'),
        };
    }

    private function snowflake(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9]{17,20}$/D', $value) === 1;
    }

    private function reply(string $content): JsonResponse
    {
        return response()->json([
            'type' => 4,
            'data' => [
                'content' => $content,
                'flags' => 64,
                'allowed_mentions' => ['parse' => []],
            ],
        ])->header('Cache-Control', 'no-store');
    }

    private function schedule(string $name, string $channel): string
    {
        // Only a current revision already explicitly published to this same channel is eligible.
        // Never project notes, PIC, identities, or unpublished event data into Discord.
        if (! config('services.discord.calendar_enabled') || config('services.discord.calendar_channel_id') !== $channel) {
            return 'Jadwal Discord belum diaktifkan.';
        }

        try {
            if (! Schema::hasTable('calendar_events') || ! Schema::hasTable('calendar_discord_messages')) {
                return 'Kalender LX belum tersedia.';
            }

            $now = CarbonImmutable::now('UTC');
            $query = DB::table('calendar_events as e')
                ->join('calendar_discord_messages as d', 'd.calendar_event_id', '=', 'e.id')
                ->where('d.channel_id', $channel)
                ->where('d.state', 'synced')
                ->whereNotNull('d.message_id')
                ->whereColumn('d.synced_version', 'e.version')
                ->whereIn('e.status', ['tentative', 'confirmed'])
                ->where('e.ends_at', '>', $now)
                ->where('e.starts_at', '<', $now->addDays(30));
            if ($name === 'today') {
                $query->where('e.starts_at', '<', $now->setTimezone('Asia/Jakarta')->startOfDay()->addDay()->utc());
            }
            if (in_array($name, ['scrim', 'nextscrim'], true)) {
                $query->where('e.category', 'scrim');
            }
            if ($name === 'nextscrim') {
                $query->where('e.starts_at', '>=', $now);
            }

            $events = $query->orderBy('e.starts_at')->orderBy('e.id')->limit($name === 'nextscrim' ? 1 : 5)
                ->get(['e.title', 'e.starts_at', 'e.ends_at']);
        } catch (QueryException) {
            return 'Kalender LX sedang tidak tersedia.';
        }

        if ($events->isEmpty()) {
            return 'Belum ada jadwal yang dipublikasikan untuk periode ini.';
        }

        $lines = ['Jadwal LX (WIB):'];
        foreach ($events as $event) {
            $title = preg_replace('/[\\r\\n\\x00-\\x1F\\x7F]/u', ' ', $event->title) ?? '';
            $title = str_replace(['<', '>', '@', '`', '*', '_', '~', '|', '[', ']', '(', ')', '#', '\\'], ' ', $title);
            $start = CarbonImmutable::parse($event->starts_at, 'UTC')->setTimezone('Asia/Jakarta');
            $end = CarbonImmutable::parse($event->ends_at, 'UTC')->setTimezone('Asia/Jakarta');
            $lines[] = $start->format('d M H:i').' – '.$end->format('d M H:i').' WIB | '.$title;
        }
        $lines[] = 'https://luxuryelite.web.id/calendar';

        return implode("\n", $lines);
    }
}
