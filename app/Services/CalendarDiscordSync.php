<?php

namespace App\Services;

use App\Models\CalendarEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class CalendarDiscordSync
{
    private const TABLE = 'calendar_discord_messages';

    private function target(): ?array
    {
        if (! config('services.discord.calendar_enabled')) {
            return null;
        }
        $url = config('services.discord.calendar_webhook');
        $channel = config('services.discord.calendar_channel_id');
        if (! is_string($url) || ! is_string($channel)
            || ! preg_match('~^https://discord\.com/api/(?:v10/)?webhooks/([0-9]{17,20})/([A-Za-z0-9_-]{20,200})$~D', $url, $matches)
            || ! preg_match('/^[0-9]{17,20}$/D', $channel)) {
            return null;
        }

        return ['url' => $url, 'webhook_id' => $matches[1], 'channel_id' => $channel];
    }

    public function available(): bool
    {
        return $this->target() !== null && Schema::hasTable(self::TABLE) && Schema::hasTable('calendar_events');
    }

    public function statuses(array $ids): array
    {
        if (! Schema::hasTable(self::TABLE)) {
            return [];
        }

        return DB::table(self::TABLE)->whereIn('calendar_event_id', $ids)
            ->get(['calendar_event_id', 'state', 'synced_version'])
            ->keyBy('calendar_event_id')->map(fn ($row) => [
                'state' => $row->state,
                'version' => $row->synced_version,
            ])->all();
    }

    /**
     * Only an explicit privileged publication may create the first message.
     * A reserved create with an uncertain outcome must never be retried blindly.
     */
    public function sync(int $id, ?int $expectedVersion = null): string
    {
        $target = $this->target();
        if (! $target || ! $this->available()) {
            return 'disabled';
        }
        $attempt = (string) Str::uuid();
        $claim = DB::transaction(function () use ($id, $expectedVersion, $target, $attempt): array|string {
            $event = CalendarEvent::with(['division:id,name', 'team:id,name'])->lockForUpdate()->findOrFail($id);
            if ($expectedVersion !== null && $event->version !== $expectedVersion) {
                return 'stale';
            }
            $row = DB::table(self::TABLE)->where('calendar_event_id', $id)->lockForUpdate()->first();
            if (! $row && $expectedVersion === null) {
                return 'unpublished';
            }
            if ($row) {
                if ($row->webhook_id !== $target['webhook_id'] || $row->channel_id !== $target['channel_id'] || $row->state === 'review') {
                    return 'review';
                }
                if ($row->state === 'sending') {
                    if ($row->attempted_at > now()->subMinutes(2)->toDateTimeString()) {
                        return 'busy';
                    }
                    if (! $row->message_id) {
                        DB::table(self::TABLE)->where('calendar_event_id', $id)->update(['state' => 'review', 'error_code' => 'uncertain_create', 'updated_at' => now()]);

                        return 'review';
                    }
                }
                if ($row->retry_at && $row->retry_at > now()->toDateTimeString()) {
                    return 'retry';
                }
                if ($row->state === 'synced' && (int) $row->synced_version === $event->version) {
                    return 'synced';
                }
                if (! $row->message_id && $expectedVersion === null) {
                    return 'unpublished';
                }
            }
            $fields = ['state' => 'sending', 'attempt_id' => $attempt, 'attempted_at' => now(), 'retry_at' => null, 'error_code' => null, 'updated_at' => now()];
            if ($row) {
                DB::table(self::TABLE)->where('calendar_event_id', $id)->update($fields);
            } else {
                DB::table(self::TABLE)->insert($fields + [
                    'calendar_event_id' => $id,
                    'webhook_id' => $target['webhook_id'],
                    'channel_id' => $target['channel_id'],
                    'created_at' => now(),
                ]);
            }

            return ['event' => $event, 'message_id' => $row?->message_id];
        });
        if (is_string($claim)) {
            return $claim;
        }
        $event = $claim['event'];
        $message = $claim['message_id'];
        $state = 'retry';
        $error = 'destination_unavailable';
        $retryAt = now()->addMinutes(2);
        $sent = false;
        $permanentStatusCodes = [400, 401, 403, 404, 405, 413, 422];
        try {
            $http = Http::acceptJson()->asJson()->connectTimeout(3)->timeout(8)->withOptions(['allow_redirects' => false]);
            $destination = $http->get($target['url']);
            if ($destination->successful()
                && $destination->json('id') === $target['webhook_id']
                && $destination->json('channel_id') === $target['channel_id']
                && $destination->json('type') === 1) {
                $sent = true;
                $response = $message
                    ? $http->patch($target['url'].'/messages/'.$message, $this->payload($event))
                    : $http->post($target['url'].'?wait=true', $this->payload($event));
                $returnedId = $response->json('id');
                if ($response->successful() && is_string($returnedId)
                    && preg_match('/^[0-9]{17,20}$/D', $returnedId)
                    && $response->json('channel_id') === $target['channel_id']
                    && (! $message || $message === $returnedId)) {
                    $message = $returnedId;
                    $state = 'synced';
                    $error = null;
                } elseif ($response->status() === 429) {
                    $retryAt = now()->addSeconds(max(120, (int) ceil((float) $response->json('retry_after'))));
                    $error = 'rate_limited';
                } elseif (in_array($response->status(), $permanentStatusCodes, true)) {
                    // Permanent rejections (revoked webhook, deleted message, invalid payload) must not be
                    // retried forever by the scheduler: park the row for human review instead.
                    $state = 'review';
                    $error = 'request_rejected';
                } elseif ($message && $response->status() >= 500) {
                    $error = 'remote_unavailable';
                } else {
                    $state = 'review';
                    $error = $message ? 'message_not_confirmed' : 'uncertain_create';
                }
            } elseif (in_array($destination->status(), $permanentStatusCodes, true)) {
                $state = 'review';
                $error = 'destination_unavailable';
            } elseif ($destination->successful()) {
                $state = 'review';
                $error = 'destination_mismatch';
            }
        } catch (Throwable) {
            // Never log an HTTP exception or response: the URL contains the webhook secret.
            if ($sent && ! $message) {
                $state = 'review';
                $error = 'uncertain_create';
            } else {
                $error = 'connection_failed';
            }
        }
        $fields = [
            'state' => $state,
            'error_code' => $error,
            'retry_at' => $state === 'retry' ? $retryAt : null,
            'attempt_id' => null,
            'updated_at' => now(),
        ];
        if ($state === 'synced') {
            $fields += ['message_id' => $message, 'synced_version' => $event->version];
        }
        DB::table(self::TABLE)->where('calendar_event_id', $id)->where('attempt_id', $attempt)->update($fields);

        return $state;
    }

    public function reconcile(): void
    {
        if (! $this->available()) {
            return;
        }
        $ids = DB::table(self::TABLE.' as d')->join('calendar_events as e', 'e.id', '=', 'd.calendar_event_id')
            ->whereNotNull('d.message_id')->whereColumn('d.synced_version', '<', 'e.version')
            ->whereIn('d.state', ['synced', 'retry', 'sending'])
            ->where(fn ($query) => $query->whereNull('d.retry_at')->orWhere('d.retry_at', '<=', now()))
            ->where(fn ($query) => $query->where('d.state', '!=', 'sending')->orWhere('d.attempted_at', '<=', now()->subMinutes(2)))
            ->orderBy('d.attempted_at')->limit(10)->pluck('d.calendar_event_id');
        foreach ($ids as $id) {
            $this->sync((int) $id);
        }
    }

    private function payload(CalendarEvent $event): array
    {
        $status = ['tentative' => 'Tentatif', 'confirmed' => 'Terkonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$event->status];
        $category = ['scrim' => 'Scrim', 'internal' => 'Latihan internal', 'tournament' => 'Turnamen', 'meeting' => 'Meeting'][$event->category];
        $starts = $event->starts_at->setTimezone(CalendarEvent::TIMEZONE);
        $ends = $event->ends_at->setTimezone(CalendarEvent::TIMEZONE);
        $fields = [
            ['name' => 'Status', 'value' => $status, 'inline' => true],
            ['name' => 'Kategori', 'value' => $category, 'inline' => true],
            ['name' => 'Waktu', 'value' => $starts->format('d M Y H:i').' – '.$ends->format('d M Y H:i').' WIB', 'inline' => false],
            ['name' => 'Waktu lokal Discord', 'value' => '<t:'.$starts->timestamp.':F> – <t:'.$ends->timestamp.':t>', 'inline' => false],
            ['name' => 'Divisi / Tim', 'value' => ($event->division?->name ?? 'Seluruh LX').' / '.($event->team?->name ?? '—'), 'inline' => false],
        ];
        if ($event->opponent) {
            $fields[] = ['name' => 'Lawan', 'value' => $event->opponent, 'inline' => true];
        }
        if ($event->format) {
            $fields[] = ['name' => 'Format', 'value' => $event->format, 'inline' => true];
        }

        return [
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'title' => $event->title,
                'url' => route('calendar.index', ['date' => $starts->toDateString()]),
                'color' => $event->status === 'cancelled' ? 0x64748B : 0xD4AF37,
                'fields' => $fields,
                'footer' => ['text' => 'LX Calendar | Event #'.$event->id.' | Rev '.$event->version],
            ]],
        ];
    }
}
