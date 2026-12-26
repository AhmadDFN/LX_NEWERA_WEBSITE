<?php

namespace App\Http\Controllers\Discord;

use App\Services\DiscordDestinations;
use App\Services\DiscordPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InteractionController
{
    private const MAX_CONTENT = 1800;

    public function __construct(private readonly DiscordDestinations $destinations) {}

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(DiscordPolicy::enabled(), 404);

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
        $allowedRoles = config('izuna.allowed_role_ids');
        if (! $this->snowflake($guild) || ! $this->snowflake($channel) || ! $this->validAllowlist($allowedRoles)
            || ($payload['guild_id'] ?? null) !== $guild) {
            return $this->reply('Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.');
        }

        // Any verified human role from the allowlist (FAMS/Administrator/Compe) authorizes
        // the interaction; the bot role must never be part of the allowlist.
        $memberRoles = data_get($payload, 'member.roles');
        if (! is_array($memberRoles) || empty(array_intersect($allowedRoles, $memberRoles))) {
            return $this->reply('Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.');
        }

        // Commands are answered per channel: the configured general channel, or exactly
        // one division scrim channel. Unknown channels are denied outright.
        $requestedChannel = $payload['channel_id'] ?? null;
        if (! is_string($requestedChannel)) {
            return $this->reply('Akses iZuna hanya tersedia untuk anggota LX di channel yang disetujui.');
        }
        $divisionSlug = $requestedChannel === $channel ? null : $this->destinations->slugForChannel($requestedChannel);
        if ($requestedChannel !== $channel && $divisionSlug === null) {
            return $this->reply('Perintah iZuna hanya tersedia di channel yang disetujui.');
        }

        $name = data_get($payload, 'data.name');
        if (data_get($payload, 'data.type') !== 1 || ! is_string($name)) {
            return $this->reply('Perintah tidak didukung.');
        }

        return match ($name) {
            'help' => $this->reply($divisionSlug === null
                ? 'iZuna LX: /schedule, /today, /calendar, /help. Untuk jadwal scrim, gunakan /scrim atau /nextscrim di channel divisi (Detonation, Warfare, Operation).'
                : 'iZuna LX (divisi '.ucfirst($divisionSlug).'): /scrim, /nextscrim, /today, /schedule, /calendar, /help.'),
            'calendar' => $this->reply('Buka kalender LX: https://luxuryelite.web.id/calendar'),
            'scrim', 'nextscrim' => $this->reply($divisionSlug === null
                ? 'Jadwal scrim tidak ditampilkan di channel umum. Gunakan /scrim atau /nextscrim di channel divisi (Detonation, Warfare, Operation).'
                : $this->schedule($name, $divisionSlug)),
            'schedule', 'today' => $this->reply($this->schedule($name, $divisionSlug)),
            default => $this->reply('Perintah tidak dikenal. Gunakan /help.'),
        };
    }

    private function snowflake(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9]{17,20}$/D', $value) === 1;
    }

    /**
     * @param  mixed  $allowedRoles  list<string>
     */
    private function validAllowlist(mixed $allowedRoles): bool
    {
        // Fail closed: the whole list must consist of unique, well-formed human role IDs.
        return is_array($allowedRoles) && $allowedRoles !== []
            && ! in_array(false, array_map(fn ($id) => is_string($id) && $this->snowflake($id), $allowedRoles), true)
            && count($allowedRoles) === count(array_unique($allowedRoles));
    }

    private function reply(string $content): JsonResponse
    {
        return response()->json([
            'type' => 4,
            'data' => [
                'content' => mb_substr($content, 0, self::MAX_CONTENT),
                'flags' => 64,
                'allowed_mentions' => ['parse' => []],
            ],
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Division channels answer only with that division's published scrims; the general
     * channel never exposes aggregated scrim data, only non-scrim calendar entries.
     */
    private function schedule(string $name, ?string $divisionSlug): string
    {
        $target = $divisionSlug === null
            ? $this->destinations->calendar()
            : $this->destinations->scrim($divisionSlug);
        // General commands only read a publication aligned to the command channel itself.
        // A mismatched calendar channel stays disabled until explicitly authorized.
        if ($target === null || ($divisionSlug === null && $target['channel_id'] !== (string) config('izuna.channel_id'))) {
            return 'Jadwal Discord belum diaktifkan.';
        }
        $channel = $target['channel_id'];
        $webhookId = $target['webhook_id'];

        try {
            if (! Schema::hasTable('calendar_events') || ! Schema::hasTable('calendar_discord_messages')) {
                return 'Kalender LX belum tersedia.';
            }

            $now = CarbonImmutable::now('UTC');
            $query = DB::table('calendar_events as e')
                ->join('calendar_discord_messages as d', 'd.calendar_event_id', '=', 'e.id')
                ->where('d.channel_id', $channel)
                ->where('d.webhook_id', $webhookId)
                ->where('d.state', 'synced')
                ->whereNotNull('d.message_id')
                ->whereColumn('d.synced_version', 'e.version')
                ->whereIn('e.status', ['tentative', 'confirmed'])
                ->where('e.ends_at', '>', $now)
                ->where('e.starts_at', '<', $now->addDays(30));
            if ($divisionSlug === null) {
                $query->where('e.category', '!=', 'scrim');
            } else {
                $query->join('divisions as v', 'v.id', '=', 'e.division_id')->where('v.slug', $divisionSlug)
                    ->where('e.category', 'scrim');
            }
            if ($name === 'today') {
                $query->where('e.starts_at', '<', $now->setTimezone('Asia/Jakarta')->startOfDay()->addDay()->utc());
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
            return $divisionSlug === null
                ? 'Belum ada jadwal yang dipublikasikan untuk periode ini.'
                : 'Belum ada jadwal scrim '.ucfirst($divisionSlug).' yang dipublikasikan untuk periode ini.';
        }

        $lines = [$divisionSlug === null ? 'Jadwal LX (WIB):' : 'Jadwal scrim '.ucfirst($divisionSlug).' (WIB):'];
        foreach ($events as $event) {
            $line = $this->line($event);
            if ($line !== null) {
                $lines[] = $line;
            }
        }
        $lines[] = 'https://luxuryelite.web.id/calendar';

        return implode("\n", $lines);
    }

    private function line(object $event): ?string
    {
        try {
            $title = preg_replace('/[\\r\\n\\x00-\\x1F\\x7F]/u', ' ', $event->title) ?? '';
            $title = str_replace(['<', '>', '@', '`', '*', '_', '~', '|', '[', ']', '(', ')', '#', '\\'], ' ', $title);
            $start = CarbonImmutable::parse($event->starts_at, 'UTC')->setTimezone('Asia/Jakarta');
            $end = CarbonImmutable::parse($event->ends_at, 'UTC')->setTimezone('Asia/Jakarta');
        } catch (Throwable) {
            // A malformed stored date must never break the reply or leak partial data.
            return null;
        }

        return $start->format('d M H:i').' – '.$end->format('d M H:i').' WIB | '.$title;
    }
}
