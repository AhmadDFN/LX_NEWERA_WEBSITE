<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CalendarDiscordSync;
use App\Services\DiscordDestinations;
use App\Services\DiscordPolicy;
use App\Services\FonnteAgendaPublisher;
use App\Services\ScrimMatchMemberProjection;
use App\Services\ScrimTiming;
use App\Support\RolePreview;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CalendarController
{
    public function index(Request $request, CalendarDiscordSync $sync, DiscordDestinations $destinations)
    {
        $data = $request->validate([
            'date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
        ]);
        $manage = in_array(RolePreview::effective($request), [UserRole::Management, UserRole::Superadmin], true)
            && EnsurePrivilegedAuthentication::permits($request->user(), $request);
        $eventId = filter_var($request->query('event'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $today = CarbonImmutable::today(CalendarEvent::TIMEZONE);
        $selected = isset($data['date']) ? CarbonImmutable::parse($data['date'], CalendarEvent::TIMEZONE) : $today;
        $start = $selected->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $end = $start->addDays(42);
        $available = Schema::hasTable('calendar_events');
        $scrimAvailable = Schema::hasTable('scrim_matches');
        $events = $available
            ? tap(CalendarEvent::with(['division:id,name,slug', 'team:id,name', 'pic:id,name', 'pic.playerProfile:id,user_id,ign']), function ($query) use ($scrimAvailable): void {
                if ($scrimAvailable) {
                    $query->with('scrimMatch');
                }
            })
                ->where(fn ($query) => $query->where('category', '!=', 'scrim')->orWhere('status', '!=', 'cancelled'))->where('starts_at', '<', $end->utc())
                ->where('ends_at', '>', $start->utc())
                ->orderBy('starts_at')->orderBy('id')->get()
                ->filter(fn (CalendarEvent $event) => $manage || ! $scrimAvailable || ! $event->scrimMatch
                    || ScrimMatchMemberProjection::from($event->scrimMatch) !== null)
                ->map(fn (CalendarEvent $event) => $this->projection(
                    $event,
                    $manage,
                    $destinations,
                    RolePreview::current($request) !== null,
                    $scrimAvailable,
                ))
                ->values()
            : [];

        $discordAvailable = $manage && $available && RolePreview::current($request) === null && $sync->available();
        $discordStatuses = $manage && $available ? $sync->statuses(collect($events)->pluck('id')->all()) : [];
        $whatsappStatuses = $manage && Schema::hasTable('calendar_fonnte_publications')
            ? DB::table('calendar_fonnte_publications')
                ->whereIn('calendar_event_id', collect($events)->pluck('id')->all())
                ->pluck('state', 'calendar_event_id')
            : collect();
        $events = collect($events)->map(function (array $event) use ($discordStatuses, $whatsappStatuses, $manage): array {
            $state = $discordStatuses[$event['id']] ?? null;
            $event['discord_status'] = $manage && $state
                ? ($state['state'] === 'synced' && (int) $state['version'] !== $event['version'] ? 'pending' : $state['state'])
                : 'unpublished';
            if ($manage) {
                $event['whatsapp_status'] = $whatsappStatuses[$event['id']] ?? 'unpublished';
                $event['discord_publishable'] = $event['discord_publishable'] && $event['discord_status'] !== 'review';
                $event['discord_publish_reason'] = $event['discord_status'] === 'review'
                    ? 'Publikasi ditahan untuk pemeriksaan Superadmin; jangan mengirim ulang.'
                    : $event['discord_publish_reason'];
            }

            return $event;
        });

        return Inertia::render('Calendar/Index', [
            'available' => $available,
            'canEdit' => $manage && $available,
            'discordAvailable' => $discordAvailable,
            'selectedEventId' => $events->first(fn (array $event) => $event['id'] === $eventId
                && $event['starts_at'] < $selected->addDay()->format('Y-m-d\TH:i')
                && $event['ends_at'] > $selected->format('Y-m-d\TH:i'))['id'] ?? null,
            'selectedDate' => $selected->toDateString(),
            'today' => $today->toDateString(),
            'events' => $events,
            'divisions' => Division::with('teams:id,division_id,name')->orderBy('name')->get(['id', 'name', 'slug'])
                ->map(fn (Division $division) => [
                    'id' => $division->id,
                    'name' => $division->name,
                    'supports_scrim' => in_array($division->slug, DiscordDestinations::SLUGS, true),
                    'teams' => $division->teams->map(fn (Team $team) => ['id' => $team->id, 'name' => $team->name])->values(),
                ]),
            'people' => $manage && $available ? $this->people()->with('playerProfile:id,user_id,ign')->orderBy('name')->get(['id', 'name'])->map(fn (User $user) => ['id' => $user->id, 'label' => $user->playerProfile?->ign ?? $user->name]) : [],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Schema::hasTable('calendar_events'), 503, 'Migrasi kalender belum dijalankan.');
        $data = $this->validated($request);
        $repeat = (int) ($data['repeat_weeks'] ?? 1);
        unset($data['repeat_weeks']);
        $series = $repeat > 1 ? (string) Str::uuid() : null;
        DB::transaction(function () use ($request, $data, $repeat, $series): void {
            $this->validateRelations($data);
            for ($i = 0; $i < $repeat; $i++) {
                $event = CalendarEvent::create(array_replace($data, [
                    'starts_at' => $data['starts_at']->addWeeks($i),
                    'ends_at' => $data['ends_at']->addWeeks($i),
                    'series_key' => $series,
                    'created_by' => $request->user()->id,
                    'version' => 1,
                ]));
                ActivityLogger::record($request, 'calendar', 'calendar.create', 'Jadwal dibuat', 'calendar_event', $event->id, [], $this->audit($event));
            }
        });

        return back();
    }

    public function update(Request $request, int $id)
    {
        abort_unless(Schema::hasTable('calendar_events'), 503, 'Migrasi kalender belum dijalankan.');
        $data = $this->validated($request, true);
        DB::transaction(function () use ($request, $id, $data): void {
            $event = CalendarEvent::query()->lockForUpdate()->findOrFail($id);
            if (Schema::hasTable('scrim_matches') && $event->scrimMatch()->exists()) {
                throw ValidationException::withMessages(['calendar' => 'Jadwal Scrim dikelola dari modul Scrim dan tidak dapat diedit terpisah.']);
            }
            if ($event->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Jadwal telah diubah. Muat ulang kalender sebelum menyimpan.']);
            }
            if (DB::table('calendar_fonnte_publications')->where('calendar_event_id', $id)->exists()) {
                throw ValidationException::withMessages(['whatsapp' => 'Jadwal ini sudah masuk antrean publikasi WhatsApp; ubah melalui jadwal baru setelah pemeriksaan manual.']);
            }
            // A published event's Discord destination is derived from category + division;
            // changing it would silently repoint the existing message. Recovery is manual.
            if (Schema::hasTable('calendar_discord_messages')
                && DB::table('calendar_discord_messages')->where('calendar_event_id', $id)->exists()
                && ((int) ($data['division_id'] ?? 0) !== (int) ($event->division_id ?? 0)
                    || $data['category'] !== $event->category)) {
                throw ValidationException::withMessages(['division_id' => 'Jadwal ini sudah dipublikasikan ke Discord; kategori/divisi (destinasi publikasi) tidak dapat diubah. Batalkan jadwal ini dan buat jadwal baru di divisi yang benar.']);
            }
            $this->validateRelations($data, $event);
            $before = $this->audit($event);
            $event->fill(array_replace($data, ['version' => $event->version + 1]))->save();
            ActivityLogger::record($request, 'calendar', 'calendar.update', 'Jadwal diperbarui', 'calendar_event', $event->id, $before, $this->audit($event));
        });

        return back();
    }

    public function publishWhatsapp(Request $request, int $id, FonnteAgendaPublisher $publisher)
    {
        abort_if(RolePreview::current($request) !== null, 403);
        abort_if(array_diff(array_keys($request->all()), ['version']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $state = $publisher->publish($id, (int) $data['version']);
        ActivityLogger::record($request, 'calendar', 'calendar.whatsapp_publish', 'Publikasi jadwal WhatsApp', 'calendar_event', $id, [], ['state' => $state]);
        if ($state !== 'queued') {
            throw ValidationException::withMessages(['whatsapp' => match ($state) {
                'review' => 'Hasil Fonnte belum dapat dipastikan. Pemeriksaan manual diperlukan; jangan kirim ulang.',
                'already_published' => 'Publikasi WhatsApp untuk jadwal ini sudah pernah dimulai. Jangan kirim ulang.',
                default => 'Publikasi WhatsApp tidak berhasil.',
            }]);
        }

        return back();
    }

    public function publishDiscord(Request $request, int $id, CalendarDiscordSync $sync)
    {
        abort_unless(DiscordPolicy::enabled(), 404);

        abort_if(RolePreview::current($request) !== null, 403);
        abort_if(array_diff(array_keys($request->all()), ['version']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $state = $sync->sync($id, (int) $data['version']);
        ActivityLogger::record($request, 'calendar', 'calendar.discord_sync', 'Sinkronisasi jadwal Discord', 'calendar_event', $id, [], ['state' => $state]);
        if ($state !== 'synced') {
            throw ValidationException::withMessages(['discord' => match ($state) {
                'disabled' => 'Sinkronisasi Discord belum dikonfigurasi.',
                'unroutable' => 'Divisi event scrim belum memiliki destinasi Discord yang valid. Scrim tidak dipublikasikan ke channel umum.',
                'stale' => 'Jadwal telah berubah. Muat ulang sebelum mengirim.',
                'busy' => 'Sinkronisasi sedang diproses.',
                'review' => 'Perlu pemeriksaan Superadmin agar tidak terjadi pesan ganda.',
                default => 'Sinkronisasi belum berhasil. Coba kembali setelah beberapa menit.',
            }]);
        }

        return back();
    }

    private function validated(Request $request, bool $update = false): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(CalendarEvent::CATEGORIES)],
            'division_id' => ['present', 'nullable', 'integer', 'exists:divisions,id'],
            'team_id' => ['present', 'nullable', 'integer', 'exists:teams,id'],
            'pic_user_id' => ['present', 'nullable', 'integer', 'exists:users,id'],
            'opponent' => ['nullable', 'string', 'max:120'],
            'format' => ['nullable', 'string', 'max:60'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at', 'before:2100-01-01'],
            'status' => ['required', Rule::in(CalendarEvent::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + ($update ? ['version' => ['required', 'integer', 'min:1']] : ['repeat_weeks' => ['sometimes', 'integer', 'min:1', 'max:12']]);
        abort_if(array_diff(array_keys($request->all()), array_keys($rules)) !== [], 403);
        $data = $request->validate($rules);
        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data[$key], CalendarEvent::TIMEZONE)->utc();
        }
        if ($data['ends_at']->greaterThan($data['starts_at']->addDays(7))) {
            throw ValidationException::withMessages(['ends_at' => 'Durasi kegiatan maksimal 7 hari.']);
        }
        if ($data['ends_at']->addWeeks((int) ($data['repeat_weeks'] ?? 1) - 1)->setTimezone(CalendarEvent::TIMEZONE)->year > 2099) {
            throw ValidationException::withMessages(['repeat_weeks' => 'Jadwal melewati batas tahun kalender.']);
        }

        return $data;
    }

    private function validateRelations(array $data, ?CalendarEvent $event = null): void
    {
        // A scrim's Discord destination is derived from its division: a supported division
        // is mandatory at create/update, not just at publication time.
        if ($data['category'] === 'scrim') {
            $division = empty($data['division_id'])
                ? null
                : Division::query()->lockForUpdate()->find($data['division_id']);
            if (! $division || ! in_array($division->slug, DiscordDestinations::SLUGS, true)) {
                throw ValidationException::withMessages(['division_id' => 'Scrim wajib memilih divisi yang didukung (Detonation, Warfare, Operation).']);
            }
        }
        if ($data['category'] === 'scrim' && $event?->category !== 'scrim') {
            throw ValidationException::withMessages(['category' => 'Gunakan Ajukan Scrim untuk membuat jadwal pertandingan.']);
        }
        if (! empty($data['team_id'])) {
            $team = Team::query()->lockForUpdate()->find($data['team_id']);
            if (! $team || (int) ($data['division_id'] ?? 0) !== (int) $team->division_id) {
                throw ValidationException::withMessages(['team_id' => 'Tim harus berada dalam divisi yang dipilih.']);
            }
        }
        if (! empty($data['pic_user_id']) && (int) $data['pic_user_id'] !== $event?->pic_user_id && ! $this->people()->whereKey($data['pic_user_id'])->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['pic_user_id' => 'PIC harus pengurus aktif.']);
        }
    }

    private function people()
    {
        return User::query()->whereIn('role', ['management', 'superadmin'])->where('is_active', true);
    }

    private function projection(CalendarEvent $event, bool $manage, DiscordDestinations $destinations, bool $previewing, bool $scrimAvailable): array
    {
        $linked = $scrimAvailable ? $event->scrimMatch : null;
        $linked?->setRelation('calendarEvent', $event);
        $start = $linked ? ScrimTiming::start($linked) : null;
        $startWib = $start?->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i');
        if (! $manage && $linked) {
            return [
                'id' => $event->id,
                'title' => 'Scrim',
                'start_game_wib' => $startWib,
                'category' => 'scrim',
                'division_id' => $event->division_id,
                'team_id' => $event->team_id,
                'opponent' => null,
                'format' => null,
                'status' => $event->status,
                'notes' => null,
                'starts_at' => $event->starts_at->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\\TH:i'),
                'ends_at' => $event->ends_at->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\\TH:i'),
                'division' => $event->division?->name,
                'team' => $event->team?->name,
                'pic' => null,
                'pic_user_id' => null,
                'series_key' => null,
                'version' => 0,
                'discord_destination' => null,
                'discord_publishable' => false,
                'discord_publish_reason' => null,
            ];
        }

        $target = $manage ? $destinations->forEvent($event) : null;
        $syncAvailable = $manage && $target !== null && Schema::hasTable('calendar_discord_messages');
        $destinationReason = $manage ? $this->destinationReason($event, $target, $syncAvailable) : null;

        $projection = $event->only('id', 'title', 'category', 'division_id', 'team_id', 'opponent', 'format', 'status', 'notes') + [
            'starts_at' => $event->starts_at->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\TH:i'),
            'division' => $event->division?->name,
            'team' => $event->team?->name,
            'division_slug' => $event->division?->slug,
            'pic' => $event->pic?->playerProfile?->ign ?? ($manage ? $event->pic?->name : null),
            'pic_user_id' => $manage ? $event->pic_user_id : null,
            'series_key' => $manage ? $event->series_key : null,
            'version' => $manage ? $event->version : 0,
            'discord_destination' => $manage ? [
                'label' => $event->category === 'scrim'
                    ? 'Scrim · '.($event->division?->name ?? 'Divisi belum dipilih')
                    : 'Kalender umum',
                'ready' => $syncAvailable,
                'reason' => $destinationReason,
            ] : null,
            'discord_publishable' => $syncAvailable && ! $previewing,
            'discord_publish_reason' => $syncAvailable
                ? ($previewing ? 'Publikasi dinonaktifkan selama pratinjau role.' : null)
                : $destinationReason,
        ];

        if ($manage && $scrimAvailable && $event->scrimMatch) {
            $match = $event->scrimMatch;
            $toLocalInput = fn ($value): ?string => $value?->setTimezone(CalendarEvent::TIMEZONE)->format('Y-m-d\\TH:i');

            $projection['scrim'] = [
                'match_id' => $match->id,
                'version' => $match->version,
                'status' => $match->status,
                'open_room_at' => $toLocalInput($match->open_room_at),
                'start_game_overridden' => $match->start_game_override_at !== null,
                'start_game_at' => $startWib,
                'zenaf' => $match->series_kind === 'zenaf',
                'interval_minutes' => ScrimTiming::interval($match),
                'deadline' => $toLocalInput(ScrimTiming::deadline($match)),
                'can_extend' => ! $previewing && $match->status === 'CONFIRMED' && $event->status === 'confirmed'
                    && $start?->isFuture() && ScrimTiming::deadline($match)?->lt($start),
                'scheduled_ends_at' => $toLocalInput($match->scheduled_ends_at),
            ];
        }

        return $projection;
    }

    private function destinationReason(CalendarEvent $event, ?array $target, bool $syncAvailable): ?string
    {
        if ($syncAvailable) {
            return null;
        }
        if (! DiscordPolicy::publicationEnabled()) {
            return 'Integrasi Discord kalender belum diaktifkan.';
        }
        if ($target !== null) {
            return 'Integrasi kalender belum tersedia sepenuhnya.';
        }
        if ($event->category === 'scrim') {
            if (! in_array($event->division?->slug, DiscordDestinations::SLUGS, true)) {
                return 'Scrim harus memiliki divisi Detonation, Warfare, atau Operation.';
            }

            return 'Destinasi scrim divisi ini belum dikonfigurasi atau tidak valid. Scrim tidak dialihkan ke kalender umum.';
        }

        return 'Destinasi kalender umum belum dikonfigurasi atau tidak valid.';
    }

    private function audit(CalendarEvent $event): array
    {
        return $event->only('category', 'division_id', 'team_id', 'pic_user_id', 'starts_at', 'ends_at', 'status', 'series_key', 'version');
    }
}
