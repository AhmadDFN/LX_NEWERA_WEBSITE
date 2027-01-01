<?php

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function scrimProjectionWarfareDivision(): Division
{
    return Division::query()->where('slug', 'warfare')->firstOrFail();
}

function scrimProjectionUnscheduledMatch(array $overrides = []): ScrimMatch
{
    return ScrimMatch::query()->create(array_replace([
        'division_id' => scrimProjectionWarfareDivision()->id,
        'status' => 'PENDING',
        'version' => 1,
    ], $overrides));
}

it('stores UTC Open Room and end instants while deriving Start Game fifteen minutes later', function () {
    $match = scrimProjectionUnscheduledMatch();

    expect(Schema::hasColumns('scrim_matches', ['opponent', 'open_room_at', 'scheduled_ends_at']))->toBeTrue();

    $match->forceFill([
        'opponent' => 'Synthetic opponent',
        'open_room_at' => '2026-12-31 16:50:00',
        'scheduled_ends_at' => '2026-12-31 17:00:00',
    ])->save();

    $scheduled = $match->fresh();

    expect($scheduled->open_room_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 16:50:00')
        ->and($scheduled->opponent)->toBe('Synthetic opponent')
        ->and($scheduled->scheduled_ends_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 17:00:00')
        ->and($scheduled->start_game_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 17:05:00')
        ->and($scheduled->start_game_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2027-01-01 00:05');
});

it('creates one authorized tentative Calendar projection from WIB input and writes an audit entry', function () {
    $division = scrimProjectionWarfareDivision();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic projection team']);
    $match = scrimProjectionUnscheduledMatch([
        'opponent' => 'Synthetic opponent',
        'team_id' => $team->id,
    ]);
    $manager = User::factory()->create(['role' => 'management']);

    $payload = [
        'version' => 1,
        'timezone' => 'Asia/Jakarta',
        'open_room_at' => '2026-12-31T23:50',
        'ends_at' => '2027-01-01T01:00',
    ];

    $this->actingAs($manager)->putJson('/management/scrims/'.$match->id.'/schedule', $payload)->assertOk();

    $scheduled = $match->fresh();
    $event = $scheduled->calendarEvent;

    expect($scheduled->calendar_event_id)->not->toBeNull()
        ->and($scheduled->open_room_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 16:50:00')
        ->and($scheduled->start_game_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2027-01-01 00:05')
        ->and($event->starts_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 16:50:00')
        ->and($event->ends_at->format('Y-m-d H:i:s'))->toBe('2026-12-31 18:00:00')
        ->and($event->status)->toBe('tentative')
        ->and($event->opponent)->toBe('Synthetic opponent')
        ->and(CalendarEvent::query()->count())->toBe(1)
        ->and(ActivityLog::query()->where('action', 'scrim.schedule')->count())->toBe(1);

    $audit = ActivityLog::query()->where('action', 'scrim.schedule')->sole();
    expect($audit->changes['after'])->not->toHaveKey('opponent')
        ->and($audit->changes['after'])->not->toHaveKey('notes')
        ->and($audit->changes['after'])->not->toHaveKey('room_code');

    $this->actingAs($manager)->put('/management/scrims/'.$match->id.'/schedule', $payload)->assertRedirect()->assertSessionHasErrors('version');
    expect(CalendarEvent::query()->count())->toBe(1)
        ->and($match->fresh()->calendar_event_id)->toBe($event->id);
});

it('reschedules in place and cancels without deleting match or calendar history', function () {
    $division = scrimProjectionWarfareDivision();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic projection team']);
    $manager = User::factory()->create(['role' => 'management']);
    $match = scrimProjectionUnscheduledMatch(['team_id' => $team->id, 'opponent' => 'Synthetic opponent']);
    $payload = ['version' => 1, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-20T20:00', 'ends_at' => '2026-12-20T22:00'];

    $this->actingAs($manager)->putJson('/management/scrims/'.$match->id.'/schedule', $payload)->assertOk();
    $firstEventId = $match->fresh()->calendar_event_id;
    $this->putJson('/management/scrims/'.$match->id.'/schedule', array_replace($payload, [
        'version' => 2, 'open_room_at' => '2026-12-21T20:00', 'ends_at' => '2026-12-21T22:00',
    ]))->assertOk();

    expect(CalendarEvent::query()->count())->toBe(1)
        ->and($match->fresh()->calendar_event_id)->toBe($firstEventId)
        ->and($match->fresh()->version)->toBe(3)
        ->and(CalendarEvent::query()->findOrFail($firstEventId)->starts_at->format('Y-m-d H:i:s'))->toBe('2026-12-21 13:00:00');

    $this->postJson('/management/scrims/'.$match->id.'/cancel', ['version' => 3])->assertOk();
    expect($match->fresh()->status)->toBe('CANCELLED')
        ->and($match->fresh()->calendar_event_id)->toBe($firstEventId)
        ->and(CalendarEvent::query()->findOrFail($firstEventId)->status)->toBe('cancelled')
        ->and(CalendarEvent::query()->count())->toBe(1)
        ->and(ActivityLog::query()->whereIn('action', ['scrim.schedule', 'scrim.reschedule', 'scrim.cancel'])->count())->toBe(3);
});

it('schedules and reschedules an opponent with a 120-character name', function (string $character) {
    $opponent = str_repeat($character, 120);
    $match = scrimProjectionUnscheduledMatch(['opponent' => $opponent]);
    $manager = User::factory()->create(['role' => 'management']);
    $url = '/management/scrims/'.$match->id.'/schedule';
    $payload = [
        'version' => 1,
        'timezone' => 'Asia/Jakarta',
        'open_room_at' => '2026-12-31T23:50',
        'ends_at' => '2027-01-01T01:00',
    ];

    $this->actingAs($manager)->putJson($url, $payload)->assertOk();

    $scheduled = $match->fresh();
    $event = $scheduled->calendarEvent;
    $expectedTitle = 'Scrim · '.str_repeat($character, 112);

    expect($scheduled->opponent)->toBe($opponent)
        ->and($event->opponent)->toBe($opponent)
        ->and($event->title)->toBe($expectedTitle)
        ->and($event->status)->toBe('tentative');

    $this->putJson($url, array_replace($payload, [
        'version' => $scheduled->version,
        'open_room_at' => '2026-12-31T23:55',
    ]))->assertOk();

    expect($match->fresh()->calendar_event_id)->toBe($event->id)
        ->and($event->fresh()->title)->toBe($expectedTitle)
        ->and($event->fresh()->opponent)->toBe($opponent)
        ->and(CalendarEvent::query()->count())->toBe(1);
})->with(['ASCII' => 'W', 'multibyte' => '界']);

it('rejects overlapping schedules for one team but allows a different team', function () {
    $division = scrimProjectionWarfareDivision();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic shared team']);
    $otherTeam = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic other team']);
    $manager = User::factory()->create(['role' => 'management']);
    $first = scrimProjectionUnscheduledMatch(['team_id' => $team->id, 'opponent' => 'First synthetic opponent']);
    $sameTeam = scrimProjectionUnscheduledMatch(['team_id' => $team->id, 'opponent' => 'Second synthetic opponent']);
    $differentTeam = scrimProjectionUnscheduledMatch(['team_id' => $otherTeam->id, 'opponent' => 'Third synthetic opponent']);
    $base = ['version' => 1, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-20T20:00', 'ends_at' => '2026-12-20T22:00'];

    $this->actingAs($manager)->putJson('/management/scrims/'.$first->id.'/schedule', $base)->assertOk();
    $this->actingAs($manager)->put('/management/scrims/'.$sameTeam->id.'/schedule', array_replace($base, [
        'open_room_at' => '2026-12-20T21:00', 'ends_at' => '2026-12-20T23:00',
    ]))->assertRedirect()->assertSessionHasErrors('open_room_at');
    $this->actingAs($manager)->putJson('/management/scrims/'.$differentTeam->id.'/schedule', $base)->assertOk();

    expect(CalendarEvent::query()->count())->toBe(2)
        ->and($sameTeam->fresh()->calendar_event_id)->toBeNull()
        ->and($differentTeam->fresh()->calendar_event_id)->not->toBeNull();
});

it('denies members and role preview from scheduling a Scrim', function () {
    $division = scrimProjectionWarfareDivision();
    $match = scrimProjectionUnscheduledMatch();
    $member = User::factory()->create(['role' => 'user']);
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $payload = ['version' => 1, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-20T20:00', 'ends_at' => '2026-12-20T22:00'];

    $this->actingAs($member)->putJson('/management/scrims/'.$match->id.'/schedule', $payload)->assertForbidden();
    $this->actingAs($owner)->withSession(['view_as' => 'user'])
        ->putJson('/management/scrims/'.$match->id.'/schedule', $payload)->assertForbidden();

    expect(CalendarEvent::query()->count())->toBe(0)
        ->and($match->fresh()->calendar_event_id)->toBeNull();
});

it('rolls back the Calendar event and Scrim schedule if audit persistence fails', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $match = scrimProjectionUnscheduledMatch(['opponent' => 'Synthetic opponent']);
    $eventName = 'eloquent.creating: '.ActivityLog::class;
    Event::listen($eventName, static function (ActivityLog $log): void {
        if ($log->action === 'scrim.schedule') {
            throw new RuntimeException('Synthetic audit storage failure.');
        }
    });

    try {
        $this->withoutExceptionHandling();
        expect(fn () => $this->actingAs($manager)->putJson('/management/scrims/'.$match->id.'/schedule', [
            'version' => 1, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-20T20:00', 'ends_at' => '2026-12-20T22:00',
        ]))->toThrow(RuntimeException::class, 'Synthetic audit storage failure.');
    } finally {
        Event::forget($eventName);
    }

    expect(CalendarEvent::query()->count())->toBe(0)
        ->and($match->fresh()->calendar_event_id)->toBeNull()
        ->and($match->fresh()->open_room_at)->toBeNull()
        ->and(ActivityLog::query()->count())->toBe(0);
});

it('prevents Calendar V1 edits from diverging a linked Scrim and hides private pending projection fields from members', function () {
    $division = scrimProjectionWarfareDivision();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic projection team']);
    $manager = User::factory()->create(['role' => 'management']);
    $member = User::factory()->create(['role' => 'user']);
    $event = CalendarEvent::query()->create([
        'title' => 'Scrim · Private opponent', 'category' => 'scrim', 'division_id' => $division->id,
        'team_id' => $team->id, 'opponent' => 'Private opponent', 'format' => '20v20',
        'starts_at' => '2026-12-31 16:50:00', 'ends_at' => '2026-12-31 18:00:00',
        'status' => 'tentative', 'notes' => 'private negotiation detail', 'created_by' => $manager->id, 'version' => 1,
    ]);
    $match = scrimProjectionUnscheduledMatch([
        'calendar_event_id' => $event->id, 'team_id' => $team->id, 'opponent' => 'Private opponent',
        'open_room_at' => '2026-12-31 16:50:00', 'scheduled_ends_at' => '2026-12-31 18:00:00',
    ]);

    $this->actingAs($manager)->patch('/management/calendar/'.$event->id, [
        'title' => 'Changed independently', 'category' => 'scrim', 'division_id' => $division->id,
        'team_id' => $team->id, 'starts_at' => '2026-12-31T20:00', 'ends_at' => '2026-12-31T22:00',
        'status' => 'confirmed', 'version' => 1,
        'pic_user_id' => null, 'opponent' => 'changed', 'format' => '20v20', 'notes' => null,
    ])->assertSessionHasErrors('calendar');

    $this->actingAs($member)->get('/calendar?date=2026-12-31')
        ->assertInertia(fn (Assert $page) => $page->where('events', []))
        ->assertDontSee('Private opponent')
        ->assertDontSee('private negotiation detail');

    $match->forceFill(['status' => 'CONFIRMED'])->save();
    $event->forceFill(['status' => 'confirmed'])->save();

    $this->get('/calendar?date=2026-12-31')->assertInertia(fn (Assert $page) => $page
        ->where('events.0.title', 'Scrim')
        ->where('events.0.opponent', null)
        ->where('events.0.notes', null))
        ->assertDontSee('Private opponent')
        ->assertDontSee('private negotiation detail');
});
