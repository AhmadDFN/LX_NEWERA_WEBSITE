<?php

use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ScrimMatchMemberProjection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function phase2bAuthScheduledMatch(): ScrimMatch
{
    $division = Division::query()->where('slug', 'warfare')->firstOrFail();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic auth team']);
    $event = CalendarEvent::query()->create([
        'title' => 'Private opponent contact must stay hidden',
        'category' => 'scrim',
        'division_id' => $division->id,
        'team_id' => $team->id,
        'opponent' => 'Private opponent contact',
        'starts_at' => '2026-12-20 13:00:00',
        'ends_at' => '2026-12-20 15:00:00',
        'status' => 'confirmed',
        'notes' => 'Private negotiation note',
    ]);

    return ScrimMatch::query()->create([
        'calendar_event_id' => $event->id,
        'division_id' => $division->id,
        'team_id' => $team->id,
        'status' => 'CONFIRMED',
        'version' => 1,
    ]);
}

it('denies guests and allows members to read only calendar projected matches', function () {
    $match = phase2bAuthScheduledMatch();
    $bid = ScrimMatch::query()->create([
        'division_id' => Division::query()->where('slug', 'warfare')->value('id'),
        'status' => 'BID',
    ]);

    expect(Gate::allows('viewAny', ScrimMatch::class))->toBeFalse();

    $member = User::factory()->create(['role' => 'user']);
    Route::middleware('web')->get('/_phase2b/member-policy/{match}', function (ScrimMatch $match) use ($bid) {
        return response()->json([
            'view_any' => Gate::allows('viewAny', ScrimMatch::class),
            'view' => Gate::allows('view', $match),
            'view_bid' => Gate::allows('view', $bid),
            'create' => Gate::allows('create', ScrimMatch::class),
            'update' => Gate::allows('update', $match),
            'delete' => Gate::allows('delete', $match),
        ]);
    });

    $this->actingAs($member)->get('/_phase2b/member-policy/'.$match->id)
        ->assertExactJson(['view_any' => true, 'view' => true, 'view_bid' => false, 'create' => false, 'update' => false, 'delete' => false]);
});

it('allows management and superadmin while View As can only reduce the effective authority', function () {
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    $match = phase2bAuthScheduledMatch();
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);

    Route::middleware('web')->get('/_phase2b/policy/{match}', fn (ScrimMatch $match) => response()->json([
        'view' => Gate::allows('view', $match),
        'create' => Gate::allows('create', ScrimMatch::class),
        'update' => Gate::allows('update', $match),
        'delete' => Gate::allows('delete', $match),
    ]));

    $this->actingAs($manager)->get('/_phase2b/policy/'.$match->id)
        ->assertExactJson(['view' => true, 'create' => true, 'update' => true, 'delete' => false]);

    $this->actingAs($owner)->withSession(['view_as' => 'management'])
        ->get('/_phase2b/policy/'.$match->id)
        ->assertExactJson(['view' => true, 'create' => true, 'update' => true, 'delete' => false]);

    $this->withSession(['view_as' => 'user'])
        ->get('/_phase2b/policy/'.$match->id)
        ->assertExactJson(['view' => true, 'create' => false, 'update' => false, 'delete' => false]);

    $completed = ScrimMatch::query()->create([
        'division_id' => Division::query()->where('slug', 'warfare')->value('id'),
        'status' => 'COMPLETED',
    ]);
    $this->withSession(['view_as' => 'management'])->get('/_phase2b/policy/'.$completed->id)
        ->assertExactJson(['view' => true, 'create' => true, 'update' => true, 'delete' => false]);
});

it('projects an explicit safe allowlist and omits private event and dynamic model fields', function () {
    $match = phase2bAuthScheduledMatch()->load(['division', 'team', 'calendarEvent']);
    $match->setAttribute('private_contact', 'private-contact-fixture');
    $match->setAttribute('room_password', 'room-secret-fixture');
    $match->setAttribute('private_media_path', 'private-media-fixture');

    $projection = ScrimMatchMemberProjection::from($match);

    expect($projection)->toHaveKeys(['id', 'status', 'division', 'team', 'calendar_event'])
        ->and($projection['division'])->toBe(['slug' => 'warfare', 'name' => 'Havoc Warfare'])
        ->and($projection['team'])->toBe('Synthetic auth team')
        ->and($projection['calendar_event'])->toHaveKeys(['id', 'starts_at_utc', 'ends_at_utc', 'status'])
        ->and($projection)->not->toHaveKeys(['version', 'opponent', 'notes', 'private_contact', 'room_password', 'private_media_path'])
        ->and(json_encode($projection))->not->toContain('private-contact-fixture', 'room-secret-fixture', 'private-media-fixture', 'Private negotiation note', 'Private opponent contact');
});

it('does not project a Calendar event that is not the matching Scrim projection', function () {
    $match = phase2bAuthScheduledMatch();
    $event = $match->calendarEvent;
    $member = User::factory()->create(['role' => 'user']);
    Route::middleware('web')->get('/_phase2b/calendar-projection/{match}', function (ScrimMatch $match) {
        return response()->json([
            'view' => Gate::allows('view', $match),
            'projection' => ScrimMatchMemberProjection::from($match) !== null,
        ]);
    });

    $path = '/_phase2b/calendar-projection/'.$match->id;
    $this->actingAs($member)->get($path)->assertExactJson(['view' => true, 'projection' => true]);

    $event->update(['category' => 'internal']);
    $this->get($path)->assertExactJson(['view' => false, 'projection' => false]);
});

it('does not attach private Calendar relations to the caller model during member authorization', function () {
    $match = phase2bAuthScheduledMatch();
    $member = User::factory()->create(['role' => 'user']);
    Route::middleware('web')->get('/_phase2b/privacy/{match}', function (ScrimMatch $match) {
        $loadedBeforeAuthorization = $match->relationLoaded('calendarEvent');
        $authorized = Gate::allows('view', $match);
        $serialized = $match->toArray();

        return response()->json([
            'loaded_before' => $loadedBeforeAuthorization,
            'authorized' => $authorized,
            'loaded_after' => $match->relationLoaded('calendarEvent'),
            'serialized_calendar_event' => array_key_exists('calendar_event', $serialized),
        ]);
    });

    $this->actingAs($member)->get('/_phase2b/privacy/'.$match->id)
        ->assertExactJson(['loaded_before' => false, 'authorized' => true, 'loaded_after' => false, 'serialized_calendar_event' => false]);
});

it('attributes audit records to the original actor even while View As is active', function () {
    $manager = User::factory()->create(['role' => 'management']);
    Route::middleware('web')->get('/_phase2b/audit-actor', function () {
        ActivityLogger::record(
            request(), 'scrim', 'test.foundation', 'Synthetic authorization fixture', 'scrim_match', 1, [], [],
        );

        return response()->noContent();
    });
    $this->actingAs($manager)->withSession(['view_as' => 'user'])->get('/_phase2b/audit-actor')->assertNoContent();

    expect(ActivityLog::sole()->actor_user_id)->toBe($manager->id)
        ->and(ActivityLog::sole()->actor_role)->toBe('management');
});

it('requires the matching authenticated actor and a current MFA proof for privileged policy abilities', function () {
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    config(['lx.enforce_privileged_authentication' => true]);
    $owner = User::factory()->withTwoFactor()->create(['username' => 'iRzell', 'role' => 'superadmin']);
    $otherManager = User::factory()->create(['role' => 'management']);

    Route::middleware('web')->get('/_phase2b/mfa/{match}', function (ScrimMatch $match) use ($otherManager) {
        return response()->json([
            'create' => Gate::allows('create', ScrimMatch::class),
            'update' => Gate::allows('update', $match),
            'mismatched_actor' => Gate::forUser($otherManager)->allows('create', ScrimMatch::class),
        ]);
    });

    $match = phase2bAuthScheduledMatch();
    $path = '/_phase2b/mfa/'.$match->id;

    $this->actingAs($owner)->get($path)
        ->assertExactJson(['create' => false, 'update' => false, 'mismatched_actor' => false]);
    $this->withSession([EnsurePrivilegedAuthentication::SESSION_KEY => 'stale-proof'])->get($path)
        ->assertExactJson(['create' => false, 'update' => false, 'mismatched_actor' => false]);
    $this->withSession([EnsurePrivilegedAuthentication::SESSION_KEY => EnsurePrivilegedAuthentication::fingerprint($owner)])
        ->get($path)
        ->assertExactJson(['create' => true, 'update' => true, 'mismatched_actor' => false]);
});

it('fails closed when the authenticated actor has no session for role preview', function () {
    $manager = User::factory()->create(['role' => 'management']);
    Route::get('/_phase2b/no-session-policy', fn () => response()->json([
        'create' => Gate::allows('create', ScrimMatch::class),
    ]));

    $this->actingAs($manager)->get('/_phase2b/no-session-policy')
        ->assertExactJson(['create' => false]);
});

it('returns a validation error instead of a database error when a team is linked to a Scrim', function () {
    $division = Division::query()->where('slug', 'warfare')->firstOrFail();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Protected synthetic team']);
    $match = ScrimMatch::query()->create([
        'division_id' => $division->id,
        'team_id' => $team->id,
        'status' => 'BID',
    ]);
    $manager = User::factory()->create(['role' => 'management']);

    $this->actingAs($manager)->delete('/management/teams/'.$team->id)->assertSessionHasErrors('team');

    expect(Team::query()->whereKey($team->id)->exists())->toBeTrue()
        ->and($match->fresh()->team_id)->toBe($team->id);
});

it('keeps the existing team deletion path usable before the Scrim migration exists', function () {
    $division = Division::query()->where('slug', 'warfare')->firstOrFail();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Pre-migration synthetic team']);
    $manager = User::factory()->create(['role' => 'management']);
    Schema::shouldReceive('hasTable')->once()->with('scrim_matches')->andReturnFalse();
    Schema::shouldReceive('hasTable')->with('player_profiles')->andReturnTrue();

    $this->actingAs($manager)->delete('/management/teams/'.$team->id)->assertRedirect();
    expect(Team::query()->whereKey($team->id)->exists())->toBeFalse();
});

it('keeps privileged authentication enforcement and exposes only the protected schedule and cancellation routes', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/management/calendar')->assertForbidden();

    $scrimMutations = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains(strtolower($route->uri()), 'scrim'))
        ->filter(fn ($route) => array_intersect(['POST', 'PUT', 'PATCH', 'DELETE'], $route->methods()) !== []);
    $expected = [
        'management/scrims',
        'management/scrims/maps/{map}',
        'management/scrims/{match}',
        'management/scrims/{match}/cancel',
        'management/scrims/{match}/confirm',
        'management/scrims/{match}/decline',
        'management/scrims/{match}/media',
        'management/scrims/{match}/media/{media}/visibility',
        'management/scrims/{match}/results',
        'management/scrims/{match}/results/finalize',
        'management/scrims/{match}/rsvp-deadline',
        'management/scrims/{match}/schedule',
        'management/scrims/{match}/start-game', // PATCH legacy
        'management/scrims/{match}/start-game', // PUT
        'scrims/{match}/rsvp',
        'superadmin/scrims/{match}/rsvp-deadline',
        'superadmin/scrims/{match}/start-game',
    ];

    expect($scrimMutations->pluck('uri')->sort()->values()->all())->toBe($expected)
        ->and($scrimMutations->every(fn ($route) => in_array(EnsurePrivilegedAuthentication::class, $route->gatherMiddleware(), true)))->toBeTrue()
        ->and(EnsurePrivilegedAuthentication::SESSION_KEY)->toBe('lx.privileged_authentication');
});
