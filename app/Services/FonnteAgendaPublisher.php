<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\FonnteConfig;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class FonnteAgendaPublisher
{
    public const ENDPOINT = 'https://api.fonnte.com/send';

    public function publish(int $eventId, int $version): string
    {
        $claim = DB::transaction(function () use ($eventId, $version): array|string {
            $event = CalendarEvent::query()->lockForUpdate()->findOrFail($eventId);
            if ($event->version !== $version) {
                throw ValidationException::withMessages(['version' => 'Jadwal telah berubah. Muat ulang sebelum mengirim.']);
            }
            if ($event->category !== 'scrim' || $event->status !== 'confirmed') {
                throw ValidationException::withMessages(['whatsapp' => 'Hanya scrim berstatus terkonfirmasi yang dapat dikirim.']);
            }
            $existing = DB::table('calendar_fonnte_publications')->where('calendar_event_id', $eventId)->first();
            if ($existing) {
                if ($existing->state === 'sending'
                    && $existing->updated_at <= now()->subSeconds(120)->toDateTimeString()) {
                    DB::table('calendar_fonnte_publications')->where('calendar_event_id', $eventId)->update([
                        'state' => 'review',
                        'updated_at' => now(),
                    ]);

                    return 'review';
                }

                return $existing->state === 'review' ? 'review' : 'already_published';
            }
            $enabled = FonnteConfig::query()->where('key', 'enabled')->value('value') === '1';
            $slug = $event->division?->slug;
            if (! $enabled || ! in_array($slug, ['warfare', 'detonation', 'operation'], true)) {
                throw ValidationException::withMessages(['whatsapp' => 'Fonnte belum diaktifkan atau scrim belum memiliki divisi yang dapat dipetakan.']);
            }
            $target = FonnteConfig::query()->where('key', 'target_'.$slug)->value('value');
            $groups = json_decode((string) FonnteConfig::query()->where('key', 'groups')->value('value'), true);
            if (! is_string($target) || ! preg_match('/^[0-9]+(?:-[0-9]+)?@g[.]us$/', $target)
                || ! is_array($groups) || ! in_array($target, array_column($groups, 'id'), true)) {
                throw ValidationException::withMessages(['whatsapp' => 'Divisi ini belum memiliki grup Fonnte yang valid. Perbarui daftar grup lalu pilih pemetaan divisi.']);
            }
            try {
                $token = app(FonnteConfig::class)->getDecryptedValue('token');
            } catch (DecryptException) {
                throw ValidationException::withMessages(['whatsapp' => 'Token Fonnte tidak dapat dibaca. Perbarui token dari System sebelum mengirim.']);
            }
            if (! $enabled || ! $target || ! $token) {
                throw ValidationException::withMessages(['whatsapp' => 'Fonnte belum diaktifkan atau konfigurasinya belum lengkap.']);
            }
            $message = $this->format($event);
            DB::table('calendar_fonnte_publications')->insert([
                'calendar_event_id' => $eventId,
                'state' => 'sending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['target' => $target, 'token' => $token, 'message' => $message];
        });
        if (is_string($claim)) {
            return $claim;
        }

        try {
            $response = Http::asForm()->withHeaders(['Authorization' => $claim['token']])
                ->connectTimeout(5)->timeout(12)->withoutRedirecting()
                ->post(self::ENDPOINT, ['target' => $claim['target'], 'message' => $claim['message']]);
            $id = $response->json('id');
            if (is_array($id)) {
                $id = count($id) === 1 ? ($id[0] ?? null) : null;
            }
            $queued = $response->successful() && $response->json('status') === true
                && ((is_string($id) && trim($id) !== '') || (is_int($id) && $id > 0));
        } catch (Throwable) {
            $queued = false;
        }
        $updated = DB::table('calendar_fonnte_publications')->where('calendar_event_id', $eventId)->where('state', 'sending')->update([
            'state' => $queued ? 'queued' : 'review',
            'updated_at' => now(),
        ]);
        if ($updated === 0) {
            // A concurrent request or operator already resolved the claim; report the persisted state.
            return DB::table('calendar_fonnte_publications')->where('calendar_event_id', $eventId)->value('state') === 'queued'
                ? 'queued'
                : 'review';
        }

        return $queued ? 'queued' : 'review';
    }

    public function format(CalendarEvent $event): string
    {
        $event->loadMissing(['division:id,name', 'team:id,name']);
        $lines = [
            'JADWAL SCRIM LX',
            $event->title,
            'Divisi: '.($event->division?->name ?? '—'),
            'Tim: '.($event->team?->name ?? '—'),
            'Tanggal: '.$event->starts_at->setTimezone(CalendarEvent::TIMEZONE)->format('d/m/Y'),
            'Waktu: '.$event->starts_at->setTimezone(CalendarEvent::TIMEZONE)->format('H:i').'–'.$event->ends_at->setTimezone(CalendarEvent::TIMEZONE)->format('H:i').' WIB',
        ];
        if ($event->opponent) {
            $lines[] = 'Lawan: '.$event->opponent;
        }
        if ($event->format) {
            $lines[] = 'Format: '.$event->format;
        }

        return implode("\n", $lines);
    }
}
