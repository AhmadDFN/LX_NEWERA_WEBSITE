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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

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
    $this->actingAs($member);
    expect(Gate::allows('viewAny', ScrimMatch::class))->toBeTrue()
        ->and(Gate::allows('view', $match))->toBeTrue()
        ->and(Gate::allows('view', $bid))->toBeFalse()
        ->and(Gate::allows('create', ScrimMatch::class))->toBeFalse()
        ->and(Gate::allows('update', $match))->toBeFalse()
        ->and(Gate::allows('delete', $match))->toBeFalse();
});

it('allows management and superadmin while View As can only reduce the effective authority', function () {
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    $match = phase2bAuthScheduledMatch();
    $manager = User::factory()->create(['role' => 'management']);
    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin']);

    $this->actingAs($manager);
    expect(Gate::allows('view', $match))->toBeTrue()
        ->and(Gate::allows('create', ScrimMatch::class))->toBeTrue()
        ->and(Gate::allows('update', $match))->toBeTrue()
        ->and(Gate::allows('delete', $match))->toBeTrue();

    Route::middleware('web')->get('/_phase2b/policy/{match}', fn (ScrimMatch $match) => response()->json([
        'view' => Gate::allows('view', $match),
        'create' => Gate::allows('create', ScrimMatch::class),
        'update' => Gate::allows('update', $match),
        'delete' => Gate::allows('delete', $match),
    ]));

    $this->actingAs($owner)->withSession(['view_as' => 'management'])
        ->get('/_phase2b/policy/'.$match->id)
        ->assertExactJson(['view' => true, 'create' => true, 'update' => true, 'delete' => true]);

    $this->withSession(['view_as' => 'user'])
        ->get('/_phase2b/policy/'.$match->id)
        ->assertExactJson(['view' => true, 'create' => false, 'update' => false, 'delete' => false]);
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
    $event->update(['category' => 'internal']);

    expect(ScrimMatchMemberProjection::from($match->fresh()))->toBeNull();

    $member = User::factory()->create(['role' => 'user']);
    $this->actingAs($member);
    expect(Gate::allows('view', $match->fresh()))->toBeFalse();
});

it('attributes audit records to the original actor even while View As is active', function () {
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager);
    session()->put('view_as', 'user');

    $request = Request::create('/');
    $request->setUserResolver(fn () => $manager);
    ActivityLogger::record(
        $request, 'scrim', 'test.foundation', 'Synthetic authorization fixture', 'scrim_match', 1, [], [],
    );

    expect(ActivityLog::sole()->actor_user_id)->toBe($manager->id)
        ->and(ActivityLog::sole()->actor_role)->toBe('management');
});

it('keeps privileged authentication enforcement and exposes no Scrim mutation route', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/management/calendar')->assertForbidden();

    $mutationMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];
    $scrimMutations = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains(strtolower($route->uri()), 'scrim'))
        ->filter(fn ($route) => array_intersect($mutationMethods, $route->methods()) !== []);

    expect($scrimMutations)->toBeEmpty()
        ->and(EnsurePrivilegedAuthentication::SESSION_KEY)->toBe('lx.privileged_authentication');
});
