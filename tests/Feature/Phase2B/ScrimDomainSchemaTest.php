<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimGame;
use App\Models\ScrimMap;
use App\Models\ScrimMatch;
use App\Models\Team;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function phase2bDivision(string $slug): Division
{
    return Division::query()->where('slug', $slug)->firstOrFail();
}

function phase2bCalendarEvent(): CalendarEvent
{
    return CalendarEvent::query()->create([
        'title' => 'Synthetic scrim projection',
        'category' => 'scrim',
        'starts_at' => '2026-12-20 13:00:00',
        'ends_at' => '2026-12-20 15:00:00',
        'status' => 'confirmed',
    ]);
}

function phase2bMatch(array $overrides = []): ScrimMatch
{
    return ScrimMatch::query()->create(array_replace([
        'division_id' => phase2bDivision('warfare')->id,
        'status' => 'BID',
        'version' => 1,
    ], $overrides));
}

it('creates only the foundational Scrim tables with status and version fields', function () {
    expect(Schema::hasTable('scrim_matches'))->toBeTrue()
        ->and(Schema::hasTable('scrim_games'))->toBeTrue()
        ->and(Schema::hasTable('scrim_maps'))->toBeTrue();
    expect(Schema::hasColumns('scrim_matches', ['division_id', 'team_id', 'calendar_event_id', 'status', 'version']))->toBeTrue();
    expect(Schema::hasColumns('scrim_games', ['scrim_match_id', 'division_id', 'scrim_map_id', 'game_number', 'status', 'version']))->toBeTrue();
    expect(Schema::hasColumns('scrim_maps', ['division_id', 'slug', 'name', 'is_active', 'provenance']))->toBeTrue();
    expect(Schema::hasColumns('scrim_matches', ['series_kind', 'series_count', 'negotiation_notes']))->toBeTrue();
    expect(Schema::hasColumns('scrim_games', ['side']))->toBeTrue();
    expect(Schema::hasTable('scrim_contacts'))->toBeTrue();
    expect(Schema::hasColumns('scrim_contacts', ['scrim_match_id', 'division_id', 'position', 'channel', 'label', 'value']))->toBeTrue();
    expect(Schema::hasColumns('scrim_media', ['scrim_match_id', 'scrim_game_id', 'path', 'vod_url']))->toBeTrue();
    expect(ScrimMatch::STATUSES)->toBe(['BOOKING', 'BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED', 'LIVE', 'COMPLETED', 'CANCELLED', 'DECLINED'])
        ->and(ScrimMatch::query()->count())->toBe(0)
        ->and(ScrimMap::query()->where('is_active', true)->count())->toBe(23);
});

it('keeps Calendar linkage optional and unique while exposing the expected domain relationships', function () {
    $division = phase2bDivision('warfare');
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Synthetic team']);
    $first = phase2bMatch(['team_id' => $team->id]);
    $second = phase2bMatch();
    $third = phase2bMatch();
    $event = phase2bCalendarEvent();

    $first->calendar_event_id = $event->id;
    $first->save();

    expect($second->calendar_event_id)->toBeNull()
        ->and($third->calendar_event_id)->toBeNull()
        ->and($first->version)->toBe(1)
        ->and($first->division->is($division))->toBeTrue()
        ->and($first->team->is($team))->toBeTrue()
        ->and($first->calendarEvent->is($event))->toBeTrue();

    expect(fn () => $second->update(['calendar_event_id' => $event->id]))
        ->toThrow(QueryException::class);
    expect(ScrimMatch::query()->whereNull('calendar_event_id')->count())->toBe(2);
});

it('enforces unique game numbers and division scoped map slugs', function () {
    $division = phase2bDivision('warfare');
    $match = phase2bMatch();
    $map = ScrimMap::query()->create([
        'division_id' => $division->id,
        'slug' => 'synthetic-map',
        'name' => 'Synthetic Map',
        'is_active' => true,
        'provenance' => 'test-only',
    ]);
    $game = ScrimGame::query()->create([
        'scrim_match_id' => $match->id,
        'division_id' => $division->id,
        'scrim_map_id' => $map->id,
        'game_number' => 1,
        'status' => 'pending',
        'version' => 1,
    ]);

    expect($match->games()->sole()->is($game))->toBeTrue();
    expect(fn () => ScrimGame::query()->create([
        'scrim_match_id' => $match->id,
        'division_id' => $division->id,
        'scrim_map_id' => $map->id,
        'game_number' => 1,
        'status' => 'pending',
        'version' => 1,
    ]))->toThrow(QueryException::class);
    expect(fn () => ScrimMap::query()->create([
        'division_id' => $division->id,
        'slug' => 'synthetic-map',
        'name' => 'Duplicate Synthetic Map',
        'is_active' => true,
        'provenance' => 'test-only',
    ]))->toThrow(QueryException::class);
});

it('rejects cross division teams, cross division maps, and invalid foreign keys', function () {
    $warfare = phase2bDivision('warfare');
    $detonation = phase2bDivision('detonation');
    $team = Team::query()->create(['division_id' => $warfare->id, 'name' => 'Warfare team']);
    $map = ScrimMap::query()->create([
        'division_id' => $warfare->id,
        'slug' => 'synthetic-map',
        'name' => 'Synthetic Map',
        'is_active' => true,
        'provenance' => 'test-only',
    ]);

    expect(fn () => phase2bMatch(['division_id' => $detonation->id, 'team_id' => $team->id]))
        ->toThrow(QueryException::class);

    $match = phase2bMatch(['division_id' => $detonation->id]);
    expect(fn () => ScrimGame::query()->create([
        'scrim_match_id' => $match->id,
        'division_id' => $detonation->id,
        'scrim_map_id' => $map->id,
        'game_number' => 1,
        'status' => 'pending',
        'version' => 1,
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('scrim_matches')->insert([
        'division_id' => 999999,
        'status' => 'BID',
        'version' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('scrim_matches')->insert([
        'division_id' => $warfare->id,
        'calendar_event_id' => 999999,
        'status' => 'BID',
        'version' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('refuses to roll back the Scrim schema before running any destructive DDL', function () {
    $migration = require database_path('migrations/2026_12_11_000001_create_scrim_domain_tables.php');

    expect(fn () => $migration->down())->toThrow(LogicException::class, 'Scrim domain migrations are forward-only.');
    expect(Schema::hasTable('scrim_matches'))->toBeTrue()
        ->and(Schema::hasTable('scrim_games'))->toBeTrue()
        ->and(Schema::hasTable('scrim_maps'))->toBeTrue();
});
