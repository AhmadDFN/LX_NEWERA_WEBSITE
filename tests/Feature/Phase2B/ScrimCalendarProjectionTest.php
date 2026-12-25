<?php

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function scrimCalendarProjectionFixture(array $overrides = []): array
{
    $division = Division::query()->firstOrCreate(
        ['slug' => 'warfare'],
        ['name' => 'Havoc Warfare'],
    );
    $team = Team::query()->create([
        'division_id' => $division->id,
        'name' => 'Synthetic projection team',
    ]);
    $manager = User::factory()->create(['role' => 'management']);
    $event = CalendarEvent::query()->create([
        'title' => 'Scrim · Synthetic opponent',
        'category' => 'scrim',
        'division_id' => $division->id,
        'team_id' => $team->id,
        'opponent' => 'Synthetic opponent',
        'format' => '20v20',
        'starts_at' => '2026-12-31 16:50:00',
        'ends_at' => '2026-12-31 18:00:00',
        'status' => 'confirmed',
        'notes' => 'Synthetic private negotiation note',
        'created_by' => $manager->id,
        'version' => 4,
    ]);
    $match = ScrimMatch::query()->create(array_replace([
        'calendar_event_id' => $event->id,
        'division_id' => $division->id,
        'team_id' => $team->id,
        'status' => 'CONFIRMED',
        'version' => 7,
        'opponent' => 'Synthetic opponent',
        'open_room_at' => '2026-12-31 16:50:00',
        'scheduled_ends_at' => '2026-12-31 18:00:00',
    ], $overrides));

    return [$manager, $event, $match];
}

it('projects linked Scrim identity and WIB times to management separately from CalendarEvent version', function () {
    [$manager, $event, $match] = scrimCalendarProjectionFixture();

    $this->actingAs($manager)->get('/management/calendar?date=2026-12-31')
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.id', $event->id)
            ->where('events.0.version', 4)
            ->where('events.0.scrim.match_id', $match->id)
            ->where('events.0.scrim.version', 7)
            ->where('events.0.scrim.status', 'CONFIRMED')
            ->where('events.0.scrim.open_room_at', '2026-12-31T23:50')
            ->where('events.0.scrim.start_game_at', '2027-01-01T00:05')
            ->where('events.0.scrim.scheduled_ends_at', '2027-01-01T01:00'));
});

it('keeps management-only Scrim projection fields out of the member calendar', function () {
    scrimCalendarProjectionFixture();
    $member = User::factory()->create(['role' => 'user']);

    $this->actingAs($member)->get('/calendar?date=2026-12-31')
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.title', 'Scrim')
            ->where('events.0.opponent', null)
            ->where('events.0.notes', null)
            ->missing('events.0.scrim')
            ->missing('events.0.scrim_match_id'))
        ->assertDontSee('Synthetic private negotiation note')
        ->assertDontSee('Synthetic opponent');
});

it('returns a dense member event list when a hidden Scrim is filtered out', function () {
    scrimCalendarProjectionFixture(['status' => 'PENDING']);
    $manager = User::factory()->create(['role' => 'management']);
    CalendarEvent::query()->create([
        'title' => 'Synthetic public meeting',
        'category' => 'meeting',
        'starts_at' => '2026-12-31 17:00:00',
        'ends_at' => '2026-12-31 18:00:00',
        'status' => 'confirmed',
        'created_by' => $manager->id,
        'version' => 1,
    ]);
    $member = User::factory()->create(['role' => 'user']);

    $this->actingAs($member)->get('/calendar?date=2026-12-31')
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.title', 'Synthetic public meeting')
            ->has('events', 1));
});

it('does not expose the management projection through a member View As session', function () {
    scrimCalendarProjectionFixture();
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);

    $this->actingAs($owner)->withSession(['view_as' => 'user'])
        ->get('/management/calendar?date=2026-12-31')
        ->assertForbidden();
});

it('leaves unlinked Calendar V1 event props without a Scrim projection', function () {
    $manager = User::factory()->create(['role' => 'management']);
    CalendarEvent::query()->create([
        'title' => 'Synthetic V1 meeting',
        'category' => 'meeting',
        'starts_at' => '2026-12-31 16:50:00',
        'ends_at' => '2026-12-31 18:00:00',
        'status' => 'confirmed',
        'created_by' => $manager->id,
        'version' => 1,
    ]);

    $this->actingAs($manager)->get('/management/calendar?date=2026-12-31')
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.title', 'Synthetic V1 meeting')
            ->missing('events.0.scrim'));
});

it('keeps Calendar V1 readable when the Scrim table is unavailable', function () {
    $manager = User::factory()->create(['role' => 'management']);
    CalendarEvent::query()->create([
        'title' => 'Synthetic V1 meeting',
        'category' => 'meeting',
        'starts_at' => '2026-12-31 16:50:00',
        'ends_at' => '2026-12-31 18:00:00',
        'status' => 'confirmed',
        'created_by' => $manager->id,
        'version' => 1,
    ]);
    Schema::shouldReceive('hasTable')
        ->andReturnUsing(fn (string $table): bool => $table !== 'scrim_matches'
            && DB::connection()->getSchemaBuilder()->hasTable($table));

    $this->actingAs($manager)->get('/management/calendar?date=2026-12-31')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('available', true)
            ->where('events.0.title', 'Synthetic V1 meeting')
            ->missing('events.0.scrim'));
});
it('orders same-day events and audits manual Start Game and reset across midnight', function () {
    [$manager, $event, $match] = scrimCalendarProjectionFixture();
    $early = $event->replicate();
    $early->forceFill(['starts_at' => '2026-12-31 14:00:00'])->save();
    $url = '/management/scrims/'.$match->id.'/schedule';
    $data = ['version' => 7, 'timezone' => 'Asia/Jakarta', 'open_room_at' => '2026-12-31T23:50', 'ends_at' => '2027-01-01T01:00', 'start_game_at' => '2027-01-01T00:20'];
    $this->actingAs($manager)->put($url, $data)->assertSessionHasErrors('override_reason');
    $data['override_reason'] = 'Perubahan jadwal';
    $this->put($url, ['start_game_at' => $data['ends_at']] + $data)->assertSessionHasErrors('start_game_at');
    $this->putJson($url, $data)->assertOk();
    $this->get('/management/calendar?date=2026-12-31')->assertInertia(fn (Assert $page) => $page->where('events.0.id', $early->id)->where('events.1.scrim.start_game_at', '2027-01-01T00:20')->where('events.1.scrim.start_game_overridden', true)->missing('events.1.scrim.override_reason'));
    $this->put($url, $data)->assertSessionHasErrors('version');
    $this->putJson($url, ['version' => 8, 'start_game_at' => null] + $data)->assertOk();
    expect($match->fresh()->start_game_at->format('H:i'))->toBe('17:05');
    $logs = ActivityLog::where('action', 'scrim.start_game_override')->orderBy('id')->get();
    expect($logs)->toHaveCount(2)->and($logs[0]->changes['after']['reason'])->toBe('Perubahan jadwal')->and($logs[1]->changes['before']['start_game_at'])->toBe('2026-12-31T17:20:00.000000Z');
});
it('protects the standalone start game route and uses the locked room window', function () {
    if (! Route::has('management.scrims.start-game')) {
        Route::middleware(['web', 'auth'])->group(base_path('routes/scrim_calendar.php'));
    }
    [$manager, $event, $match] = scrimCalendarProjectionFixture();
    $url = '/management/scrims/'.$match->id.'/start-game';
    $data = ['version' => 7, 'timezone' => 'Asia/Jakarta', 'start_game_at' => '2027-01-01T00:15', 'override_reason' => 'Penyesuaian'];
    $this->actingAs(User::factory()->create(['role' => 'user']))->patchJson($url, $data)->assertForbidden();
    $this->actingAs($manager)->patchJson($url, $data)->assertOk()->assertJsonPath('start_game_at', '2026-12-31T17:15:00.000000Z')->assertJsonPath('version', 8);
    expect($event->fresh()->starts_at->eq($event->starts_at))->toBeTrue();
});
