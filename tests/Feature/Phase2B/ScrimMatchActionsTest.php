<?php

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function matchActionsScrim(string $status, bool $scheduled = false): ScrimMatch
{
    $division = Division::where('slug', 'warfare')->sole();
    $event = $scheduled ? CalendarEvent::create([
        'title' => 'Synthetic scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2), 'status' => 'tentative', 'version' => 1,
    ]) : null;

    return ScrimMatch::create([
        'division_id' => $division->id, 'status' => $status, 'version' => 1, 'opponent' => 'Synthetic opponent',
        'calendar_event_id' => $event?->id, 'open_room_at' => $event?->starts_at, 'scheduled_ends_at' => $event?->ends_at,
    ]);
}

it('declines an unscheduled match with a recorded reason', function (string $status) {
    $match = matchActionsScrim($status);
    $this->actingAs(User::factory()->create(['role' => 'management']))->from('/scrims')
        ->post("/management/scrims/{$match->id}/decline", ['version' => 1, 'reason' => '  Lawan mundur  '])
        ->assertRedirect('/scrims')->assertSessionHasNoErrors();

    expect($match->refresh()->only('status', 'version'))->toBe(['status' => 'DECLINED', 'version' => 2]);
    $log = ActivityLog::where('action', 'scrim.decline')->sole();
    expect($log->changes)->toEqual(['before' => ['status' => $status], 'after' => ['status' => 'DECLINED', 'reason' => 'Lawan mundur']])
        ->and($log->subject_id)->toBe($match->id);
})->with(['BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED']);

it('refuses to decline without a reason, with an old version, or once scheduled', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']));
    $open = matchActionsScrim('BID');
    foreach ([[['version' => 1, 'reason' => '   '], 'reason'], [['version' => 1, 'reason' => str_repeat('a', 201)], 'reason'], [['version' => 9, 'reason' => 'Batal'], 'version']] as [$payload, $field]) {
        $this->post("/management/scrims/{$open->id}/decline", $payload)->assertSessionHasErrors($field);
    }
    foreach ([matchActionsScrim('CONFIRMED', true), matchActionsScrim('LIVE'), matchActionsScrim('DECLINED')] as $match) {
        $this->post("/management/scrims/{$match->id}/decline", ['version' => 1, 'reason' => 'Batal'])->assertSessionHasErrors('status');
    }
    expect(ScrimMatch::where('version', '!=', 1)->count())->toBe(0)->and(ActivityLog::where('action', 'scrim.decline')->count())->toBe(0);
});

it('confirms a scheduled pending match and its calendar event', function () {
    $match = matchActionsScrim('PENDING', true);
    $member = User::factory()->create();
    $this->actingAs($member)->get('/scrims')->assertInertia(fn (Assert $page) => $page->where('canManage', false))->assertDontSee('Synthetic opponent');

    $this->actingAs(User::factory()->create(['role' => 'management']))
        ->post("/management/scrims/{$match->id}/confirm", ['version' => 1])->assertSessionHasNoErrors();

    expect($match->refresh()->only('status', 'version'))->toBe(['status' => 'CONFIRMED', 'version' => 2])
        ->and($match->calendarEvent->only('status', 'version'))->toBe(['status' => 'confirmed', 'version' => 2])
        ->and(ActivityLog::where('action', 'scrim.confirm')->sole()->subject_id)->toBe($match->id);
    $this->actingAs($member)->get('/scrims')->assertSee('Synthetic opponent');
});

it('refuses to confirm an unscheduled, confirmed, or cancelled match', function () {
    $this->actingAs(User::factory()->create(['role' => 'management']));
    foreach ([matchActionsScrim('PENDING'), matchActionsScrim('CONFIRMED', true), matchActionsScrim('CANCELLED', true)] as $match) {
        $this->post("/management/scrims/{$match->id}/confirm", ['version' => 1])->assertSessionHasErrors('status');
    }
    $stale = matchActionsScrim('PENDING', true);
    $this->post("/management/scrims/{$stale->id}/confirm", ['version' => 2])->assertSessionHasErrors('version');
    $stale->calendarEvent->forceFill(['status' => 'cancelled'])->save();
    $this->post("/management/scrims/{$stale->id}/confirm", ['version' => 1])->assertSessionHasErrors('status');
    expect($stale->refresh()->status)->toBe('PENDING');
});

it('denies members, View As and unverified admins', function (string $action) {
    $match = matchActionsScrim('PENDING', $action === 'confirm');
    $url = "/management/scrims/{$match->id}/{$action}";
    $payload = ['version' => 1] + ($action === 'decline' ? ['reason' => 'Batal'] : []);
    $this->post($url, $payload)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->post($url, $payload)->assertForbidden();
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->withSession(['view_as' => 'user'])->post($url, $payload)->assertForbidden();
    $this->flushSession();
    config(['lx.enforce_privileged_authentication' => true]);
    $this->actingAs($manager)->post($url, $payload)->assertForbidden();
    expect($match->refresh()->status)->toBe('PENDING');
})->with(['decline', 'confirm']);
