<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\User;
use App\Services\ScrimQueues;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function queueScrim(string $status, ?string $when = null, ?bool $final = null, array $extra = []): ScrimMatch
{
    $division = Division::where('slug', $extra['division'] ?? 'warfare')->sole();
    $start = $when === 'past' ? now()->subDay() : now()->addDay();
    $event = $when ? CalendarEvent::create([
        'title' => 'Synthetic scrim', 'category' => 'scrim', 'division_id' => $division->id,
        'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2), 'status' => $status === 'CANCELLED' ? 'cancelled' : 'confirmed', 'version' => 1,
    ]) : null;
    $match = ScrimMatch::create([
        'division_id' => $division->id, 'status' => $status, 'version' => 2, 'opponent' => $extra['opponent'] ?? "Lawan {$status} {$when}",
        'calendar_event_id' => $event?->id, 'open_room_at' => $event?->starts_at, 'scheduled_ends_at' => $event?->ends_at,
        'negotiation_notes' => 'private-note-fixture',
    ]);
    if ($final !== null) {
        DB::table('scrim_result_revisions')->insert(['scrim_match_id' => $match->id, 'version' => 1, 'games' => '[]', 'created_at' => now(), 'finalized_at' => $final ? now() : null]);
    }

    return $match;
}

function queueManager(): User
{
    return User::factory()->create(['role' => 'management']);
}

it('puts every unfinished match in exactly one work queue', function () {
    $expected = [];
    foreach (['BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED', 'LIVE'] as $status) {
        $expected[queueScrim($status)->id] = 'plan';
    }
    foreach (['PENDING', 'CONFIRMED', 'LIVE'] as $status) {
        $expected[queueScrim($status, 'future')->id] = 'next';
        $expected[queueScrim($status, 'past')->id] = 'result';
    }
    $expected[queueScrim('COMPLETED', 'past', false)->id] = 'result';
    $expected[queueScrim('COMPLETED')->id] = 'result';
    queueScrim('COMPLETED', 'past', true);
    queueScrim('CANCELLED', 'future');
    queueScrim('DECLINED');

    $found = [];
    foreach (['next', 'plan', 'result'] as $queue) {
        foreach (ScrimQueues::query($queue, null, true)->pluck('scrim_matches.id') as $id) {
            expect($found)->not->toHaveKey($id);
            $found[$id] = $queue;
        }
    }
    ksort($found);
    expect($found)->toBe($expected)
        ->and(ScrimQueues::counts(null))->toBe(['next' => 3, 'plan' => 5, 'result' => 5])
        ->and(ScrimQueues::counts('operation'))->toBe(['next' => 0, 'plan' => 0, 'result' => 0])
        ->and(ScrimQueues::query('all', null, true)->count())->toBe(14);
});

it('explains why a result is needed', function () {
    queueScrim('PENDING', 'past');
    queueScrim('CONFIRMED', 'past');
    queueScrim('LIVE', 'past');
    queueScrim('COMPLETED', 'past', false);

    $this->actingAs(queueManager())->get('/scrims?tab=result')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'result')
            ->where('matches.data', fn ($rows) => collect($rows)->pluck('reason', 'status')->all() == [
                'PENDING' => 'Belum dikonfirmasi', 'CONFIRMED' => 'Skor belum lengkap',
                'LIVE' => 'Skor belum lengkap', 'COMPLETED' => 'Belum final']));
});

it('treats a corrected but unfinalized result as unfinished', function () {
    $match = queueScrim('COMPLETED', 'past', true);
    expect(ScrimQueues::counts(null)['result'])->toBe(0);
    DB::table('scrim_result_revisions')->insert(['scrim_match_id' => $match->id, 'version' => 2, 'games' => '[]', 'created_at' => now()]);
    expect(ScrimQueues::counts(null)['result'])->toBe(1);
});

it('shows members only confirmed and live matches', function (?string $viewAs) {
    queueScrim('CONFIRMED', 'future');
    queueScrim('LIVE', 'future');
    queueScrim('PENDING', 'future');
    queueScrim('BID');

    $this->actingAs(User::factory()->create(['role' => $viewAs ? 'management' : 'user']))->withSession($viewAs ? ['view_as' => $viewAs] : [])
        ->get('/scrims?tab=plan&status=BID&q=BID')
        ->assertOk()->assertDontSee('Lawan BID')->assertDontSee('Lawan PENDING')->assertDontSee('private-note-fixture')
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'next')->where('counts', null)->where('canManage', false)
            ->has('matches.data', 2)->missing('matches.data.0.created_wib')->missing('matches.data.0.reason'));
})->with([null, 'user']);

it('hides a scheduled match from members when its event is cancelled', function () {
    queueScrim('CONFIRMED', 'future')->calendarEvent->update(['status' => 'cancelled']);
    $this->actingAs(User::factory()->create())->get('/scrims')->assertInertia(fn (Assert $page) => $page->has('matches.data', 0));
});

it('filters by division, opponent and status, twenty per page', function () {
    foreach (range(1, 21) as $n) {
        queueScrim('BID', extra: ['opponent' => "Alpha {$n}"]);
    }
    queueScrim('BOOKING', extra: ['opponent' => 'Bravo 100%', 'division' => 'detonation']);

    $this->actingAs(queueManager());
    $total = fn (string $query, int $expected) => $this->get('/scrims?tab=all'.$query)->assertOk()->assertInertia(fn (Assert $page) => $page->where('matches.total', $expected));
    $total('', 22);
    $total('&division=detonation', 1);
    $total('&q=alpha', 21);
    $total('&q=100%25', 1);
    $total('&q=%25', 1);
    $total('&status=CANCELLED', 0);
    $total('&status=BOOKING', 1);
    $total('&status=UNKNOWN', 22);
    $this->get('/scrims?tab=all&q=alpha&page=2')->assertInertia(fn (Assert $page) => $page->has('matches.data', 1)
        ->where('filters', ['q' => 'alpha', 'status' => null])
        ->where('matches.prev_page_url', fn ($url) => str_contains($url, 'q=alpha') && str_contains($url, 'tab=all')))
        ->assertDontSee('private-note-fixture');
    $this->get('/scrims?tab=plan&q=nothing')->assertInertia(fn (Assert $page) => $page->where('matches.total', 22));
});

it('sends the old addresses to their new place', function (string $old, string $new) {
    $this->get($old)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get($old)->assertForbidden();
    $this->actingAs(queueManager())->get($old)->assertRedirect($new);
})->with([
    ['/management/scrims', '/scrims?tab=plan'],
    ['/management/scrims?division=warfare', '/scrims?tab=plan&division=warfare'],
    ['/management/scrims/records?tab=matches&q=Alpha', '/scrims?tab=all&q=Alpha'],
    ['/management/scrims/records', '/scrims?tab=result'],
    ['/management/scrims/records?q=Alpha&division=operation', '/scrims?tab=all&division=operation&q=Alpha'],
    ['/management/scrims/records?match=7', '/management/scrims/7?step=result'],
    ['/management/scrims/records?match=7&tab=matches', '/management/scrims/7?step=schedule'],
]);

it('stays open without the Scrim tables', function () {
    $this->actingAs(queueManager());
    Schema::partialMock()->shouldReceive('hasTable')->andReturnUsing(fn (string $table) => ! str_starts_with($table, 'scrim_'));
    $this->get('/scrims')->assertOk()->assertInertia(fn (Assert $page) => $page->has('matches.data', 0)->where('counts', ['next' => 0, 'plan' => 0, 'result' => 0]));
});

it('falls back to the last page once the requested one is empty', function () {
    $division = Division::where('slug', 'warfare')->sole();
    foreach (range(1, 20) as $i) {
        ScrimMatch::create(['division_id' => $division->id, 'version' => 1, 'status' => 'BID', 'opponent' => "Synthetic $i"]);
    }

    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/scrims?tab=plan&page=2')
        ->assertInertia(fn (Assert $page) => $page->has('matches.data', 20)->where('matches.current_page', 1));
});
