<?php

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimContact;
use App\Models\ScrimMap;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function phase2bBuilderDivision(): Division
{
    return Division::query()->where('slug', 'warfare')->firstOrFail();
}

function phase2bBuilderManager(): User
{
    return User::factory()->create(['role' => 'management']);
}

function phase2bBuilderPayload(array $overrides = []): array
{
    return array_merge([
        'division_id' => phase2bBuilderDivision()->id,
        'status' => 'BID',
        'opponent' => 'Synthetic opponent',
        'series_kind' => 'fixed',
        'series_count' => 2,
    ], $overrides);
}

function phase2bBuilderMap(?int $divisionId = null): ScrimMap
{
    return ScrimMap::query()->create([
        'division_id' => $divisionId ?? phase2bBuilderDivision()->id,
        'slug' => 'ascension-'.uniqid(),
        'name' => 'Ascension',
        'provenance' => 'owner-confirmed',
    ]);
}

it('creates an unscheduled BID without producing a calendar event', function () {
    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload())
        ->assertCreated()
        ->assertJsonPath('calendar_event_id', null)
        ->assertJsonPath('version', 1)
        ->assertJsonPath('status', 'BID');

    expect(ScrimMatch::query()->count())->toBe(1)
        ->and(ScrimMatch::sole()->calendar_event_id)->toBeNull()
        ->and(CalendarEvent::query()->count())->toBe(0);
});

it('validates division, team and series rules', function () {
    $manager = phase2bBuilderManager();
    $other = Division::query()->where('slug', 'detonation')->firstOrFail();
    $foreignTeam = Team::query()->create(['division_id' => $other->id, 'name' => 'Foreign synthetic team']);
    $map = phase2bBuilderMap($other->id);

    $this->actingAs($manager)->postJson('/management/scrims', phase2bBuilderPayload(['division_id' => 999999]))
        ->assertSessionHasErrors('division_id');

    $this->postJson('/management/scrims', phase2bBuilderPayload(['team_id' => $foreignTeam->id]))
        ->assertSessionHasErrors('team_id');

    $this->postJson('/management/scrims', phase2bBuilderPayload(['series_kind' => 'bo', 'series_count' => 2]))
        ->assertSessionHasErrors('series_count');

    $this->postJson('/management/scrims', phase2bBuilderPayload([
        'games' => [['game_number' => 1, 'scrim_map_id' => $map->id]],
    ]))->assertSessionHasErrors('games.0.scrim_map_id');

    $this->postJson('/management/scrims', phase2bBuilderPayload(['status' => 'COMPLETED']))
        ->assertSessionHasErrors('status');
});

it('stores fixed paired Warfare games with the same division map', function () {
    $map = phase2bBuilderMap();

    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload([
            'games' => [
                ['game_number' => 1, 'scrim_map_id' => $map->id],
                ['game_number' => 2, 'scrim_map_id' => $map->id],
            ],
        ]))->assertCreated();

    $games = ScrimMatch::sole()->games()->orderBy('game_number')->get();
    expect($games)->toHaveCount(2)
        ->and($games->pluck('game_number')->all())->toBe([1, 2])
        ->and($games->pluck('scrim_map_id')->all())->toBe([$map->id, $map->id])
        ->and($games->pluck('status')->all())->toBe(['pending', 'pending']);
});

it('derives Start Game as Open Room plus 15 minutes including midnight rollover', function () {
    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload([
            'status' => 'NEGOTIABLE',
            'open_room_at' => '2026-12-26T23:50',
            'ends_at' => '2026-12-27T01:30',
        ]))->assertCreated()
        ->assertJsonPath('start_game_at', '2026-12-26T17:05:00.000000Z');

    $match = ScrimMatch::sole();
    expect($match->open_room_at->toISOString())->toBe('2026-12-26T16:50:00.000000Z')
        ->and($match->start_game_at->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-12-27 00:05');
});

it('rejects private contact fields before any audit record is written', function () {
    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload(['private_contact' => 'private-contact-fixture']))
        ->assertForbidden();

    expect(ScrimMatch::query()->count())->toBe(0)
        ->and(ActivityLog::query()->count())->toBe(0)
        ->and(json_encode(ActivityLog::query()->get()->toArray()))->not->toContain('private-contact-fixture');
});

it('writes a safe audit payload without contacts, notes or room details', function () {
    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload())
        ->assertCreated();

    $log = ActivityLog::sole();
    expect($log->action)->toBe('scrim.build')
        ->and(json_encode($log->changes))->not->toContain('private_contact', 'notes', 'room_password');
});

it('enforces optimistic version, one-request semantics and requires complete details to change linked matches', function () {
    $match = ScrimMatch::query()->create(phase2bBuilderPayload(['version' => 1]));
    $manager = phase2bBuilderManager();

    $this->actingAs($manager)->putJson('/management/scrims/'.$match->id, phase2bBuilderPayload([
        'version' => 0,
        'status' => 'NEGOTIABLE',
    ]))->assertSessionHasErrors('version');

    $this->putJson('/management/scrims/'.$match->id, phase2bBuilderPayload([
        'version' => 1,
        'status' => 'NEGOTIABLE',
    ]))->assertOk()->assertJsonPath('version', 2);

    // Double click with the stale version must not create a second record.
    $this->putJson('/management/scrims/'.$match->id, phase2bBuilderPayload([
        'version' => 1,
        'status' => 'NEGOTIABLE',
    ]))->assertSessionHasErrors('version');

    expect(ScrimMatch::query()->count())->toBe(1)
        ->and($match->fresh()->version)->toBe(2);

    $event = CalendarEvent::query()->create([
        'title' => 'Synthetic linked event',
        'category' => 'scrim',
        'division_id' => $match->division_id,
        'starts_at' => '2026-12-26 13:00:00',
        'ends_at' => '2026-12-26 15:00:00',
        'status' => 'tentative',
    ]);
    $match->forceFill(['calendar_event_id' => $event->id, 'status' => 'PENDING'])->save();

    $this->putJson('/management/scrims/'.$match->id, phase2bBuilderPayload([
        'version' => 2,
        'status' => 'PENDING',
    ]))->assertSessionHasErrors(['contacts', 'open_room_at']);
});

it('denies members, View As Member and guests from builder mutations', function () {
    $payload = phase2bBuilderPayload();

    $this->postJson('/management/scrims', $payload)->assertRedirect('/login');

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->postJson('/management/scrims', $payload)->assertForbidden();

    $this->actingAs(phase2bBuilderManager())->withSession(['view_as' => 'user'])
        ->postJson('/management/scrims', $payload)->assertForbidden();

    expect(ScrimMatch::query()->count())->toBe(0);
});

it('fails closed with 503 when the Scrim schema is unavailable', function () {
    Schema::shouldReceive('hasTable')->andReturnFalse();

    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload())->assertStatus(503);
});

it('persists series settings, sides and private notes, then restores them for editing', function () {
    $map = phase2bBuilderMap();

    $this->actingAs(phase2bBuilderManager())
        ->postJson('/management/scrims', phase2bBuilderPayload([
            'series_kind' => 'bo',
            'series_count' => 3,
            'negotiation_notes' => 'Synthetic private note fixture',
            'games' => [
                ['game_number' => 1, 'scrim_map_id' => $map->id, 'side' => 'attack'],
                ['game_number' => 2, 'scrim_map_id' => $map->id, 'side' => 'defend'],
                ['game_number' => 3, 'scrim_map_id' => $map->id, 'side' => 'attack'],
            ],
        ]))->assertCreated();

    $match = ScrimMatch::sole();
    $rawNotes = DB::table('scrim_matches')->where('id', $match->id)->value('negotiation_notes');

    expect($match->series_kind)->toBe('bo')
        ->and($match->series_count)->toBe(3)
        ->and($match->negotiation_notes)->toBe('Synthetic private note fixture')
        ->and($rawNotes)->not->toBe('Synthetic private note fixture')
        ->and($match->games()->orderBy('game_number')->pluck('side')->all())->toBe(['attack', 'defend', 'attack']);

    $this->actingAs(phase2bBuilderManager())
        ->get('/management/scrims/'.$match->id)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Scrim/Match')
            ->where('builder.match.series_kind', 'bo')
            ->where('builder.match.series_count', 3)
            ->where('builder.match.negotiation_notes', 'Synthetic private note fixture')
            ->where('builder.match.games.0.side', 'attack')
            ->where('builder.match.games.1.side', 'defend'));
});

it('keeps private contacts encrypted and out of the board and audit payload', function () {
    $manager = phase2bBuilderManager();

    $this->actingAs($manager)
        ->postJson('/management/scrims', phase2bBuilderPayload([
            'contacts' => [
                ['channel' => 'whatsapp', 'label' => 'PIC Lawan', 'value' => 'synthetic-contact-fixture-01'],
            ],
        ]))->assertCreated();

    $match = ScrimMatch::sole();
    $contact = ScrimContact::sole();
    $rawValue = DB::table('scrim_contacts')->where('id', $contact->id)->value('value');

    expect($rawValue)->not->toBe('synthetic-contact-fixture-01')
        ->and($contact->value)->toBe('synthetic-contact-fixture-01')
        ->and($contact->position)->toBe(1)
        ->and($contact->channel)->toBe('whatsapp');

    $audit = json_encode(ActivityLog::query()->get()->toArray());
    expect($audit)->not->toContain('synthetic-contact-fixture-01', 'PIC Lawan');

    $this->actingAs($manager)->get('/scrims?tab=plan')
        ->assertOk()
        ->assertDontSee('synthetic-contact-fixture-01');

    $this->actingAs($manager)->get('/management/scrims/'.$match->id)
        ->assertInertia(fn (Assert $page) => $page
            ->where('builder.match.contacts.0.channel', 'whatsapp')
            ->where('builder.match.contacts.0.label', 'PIC Lawan')
            ->where('builder.match.contacts.0.value', 'synthetic-contact-fixture-01'));
});

it('validates contact channel, contact value, contact count and game side', function () {
    $manager = phase2bBuilderManager();

    $this->actingAs($manager)->postJson('/management/scrims', phase2bBuilderPayload([
        'contacts' => [['channel' => 'pigeon', 'value' => 'synthetic-value']],
    ]))->assertSessionHasErrors('contacts.0.channel');

    $this->postJson('/management/scrims', phase2bBuilderPayload([
        'contacts' => [['channel' => 'whatsapp', 'value' => '']],
    ]))->assertSessionHasErrors('contacts.0.value');

    $this->postJson('/management/scrims', phase2bBuilderPayload([
        'contacts' => array_map(fn (int $index): array => ['channel' => 'whatsapp', 'value' => 'value-'.$index], range(1, 7)),
    ]))->assertSessionHasErrors('contacts');

    $this->postJson('/management/scrims', phase2bBuilderPayload([
        'games' => [['game_number' => 1, 'side' => 'sideways']],
    ]))->assertSessionHasErrors('games.0.side');

    expect(ScrimMatch::query()->count())->toBe(0);
});

it('replaces contacts and clears omitted sides on rebuild', function () {
    $manager = phase2bBuilderManager();

    $this->actingAs($manager)->postJson('/management/scrims', phase2bBuilderPayload([
        'contacts' => [
            ['channel' => 'whatsapp', 'label' => 'PIC', 'value' => 'first-contact'],
            ['channel' => 'telegram', 'label' => 'Coach', 'value' => 'second-contact'],
        ],
        'games' => [
            ['game_number' => 1, 'side' => 'attack'],
            ['game_number' => 2, 'side' => 'defend'],
        ],
    ]))->assertCreated();

    $match = ScrimMatch::sole();

    $this->putJson('/management/scrims/'.$match->id, phase2bBuilderPayload([
        'version' => 1,
        'contacts' => [['channel' => 'email', 'value' => 'third-contact@example.test']],
        'games' => [
            ['game_number' => 1, 'side' => 'defend'],
            ['game_number' => 2],
        ],
    ]))->assertOk();

    $contacts = $match->fresh()->contacts()->orderBy('position')->get();

    expect($contacts)->toHaveCount(1)
        ->and($contacts->first()->value)->toBe('third-contact@example.test')
        ->and($contacts->first()->position)->toBe(1)
        ->and($match->fresh()->games()->orderBy('game_number')->pluck('side')->all())->toBe(['defend', null]);
});
