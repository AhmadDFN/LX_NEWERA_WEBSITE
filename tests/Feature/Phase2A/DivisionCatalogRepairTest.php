<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('provides the three official divisions after migrations without requiring a seeder', function () {
    expect(Division::query()->pluck('name', 'slug')->sortKeys()->all())->toBe([
        'detonation' => 'Detonation 5v5',
        'operation' => 'Hazard Operations 3v3',
        'warfare' => 'Havoc Warfare',
    ]);
});

it('repairs an empty division catalog and permits scrim creation while Discord is disabled', function () {
    config(['services.discord.calendar_enabled' => false, 'izuna.enabled' => false]);

    // RefreshDatabase uses a disposable test database, never production.
    DB::table('scrim_maps')->delete();
    DB::table('divisions')->delete();
    expect(Division::count())->toBe(0);

    $migration = require database_path('migrations/2026_12_10_000001_ensure_official_scrim_divisions.php');
    $migration->up();
    $migration->up();

    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/management/calendar?date=2026-12-20')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Calendar/Index')
            ->where('canEdit', true)
            ->where('discordAvailable', false)
            ->has('divisions', 3)
            ->where('divisions.0.supports_scrim', true)
            ->where('divisions.1.supports_scrim', true)
            ->where('divisions.2.supports_scrim', true));

    foreach (Division::all() as $division) {
        $this->post('/management/calendar', [
            'title' => 'QA training '.$division->slug,
            'category' => 'internal',
            'division_id' => $division->id,
            'team_id' => null,
            'pic_user_id' => null,
            'opponent' => null,
            'format' => null,
            'starts_at' => '2026-12-20T20:00',
            'ends_at' => '2026-12-20T22:00',
            'status' => 'confirmed',
            'notes' => null,
        ])->assertSessionHasNoErrors();
    }

    expect(CalendarEvent::count())->toBe(3);
    expect(Division::count())->toBe(3);
});

it('preserves existing division identities names timestamps and team links during partial repair', function () {
    DB::table('scrim_maps')->delete();
    DB::table('divisions')->whereIn('slug', ['detonation', 'operation'])->delete();
    $division = Division::where('slug', 'warfare')->sole();
    $division->update(['name' => 'Existing fixture name']);
    $team = Team::create(['division_id' => $division->id, 'name' => 'QA preserved team']);
    $before = DB::table('divisions')->where('id', $division->id)->first();

    $migration = require database_path('migrations/2026_12_10_000001_ensure_official_scrim_divisions.php');
    $migration->up();
    $migration->up();

    expect(Division::count())->toBe(3);
    expect(DB::table('divisions')->where('id', $division->id)->first())->toEqual($before);
    expect($team->fresh()->division_id)->toBe($division->id);

    expect(fn () => $migration->down())->toThrow(LogicException::class, 'Official division catalog repair is forward-only.');
    expect(Division::count())->toBe(3);
});
