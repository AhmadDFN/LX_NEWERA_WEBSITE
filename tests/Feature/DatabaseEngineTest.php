<?php

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\ScrimGame;
use App\Models\ScrimMap;
use App\Models\ScrimMatch;
use App\Models\Team;
use App\Models\User;
use App\Services\GovernanceRules;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

it('upgrades legacy accounts and serializes concurrent roster writes', function () {
    if (! getenv('LX_TEST_DISPOSABLE_MYSQL')) {
        $this->markTestSkipped('Requires the isolated MySQL CI database.');
    }

    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('lx_ci');
    $this->artisan('migrate:fresh', [
        '--path' => collect(glob(database_path('migrations/*.php')))
            ->filter(fn (string $path) => basename($path) < '2026_12_05_000001_add_lx_access_to_users.php')
            ->values()->all(),
        '--realpath' => true,
    ])->assertSuccessful();
    $id = DB::table('users')->insertGetId([
        'name' => 'Legacy fixture', 'email' => 'legacy-fixture@example.test',
        'password' => bcrypt('fixture-password'),
    ]);
    $this->artisan('migrate', ['--seed' => true])->assertSuccessful();
    expect(Schema::hasColumn('scrim_maps', 'photo_id'))->toBeTrue();
    expect(User::findOrFail($id)->username)->toBe("member-$id");

    $division = Division::where('slug', 'operation')->sole();
    $team = Team::create(['division_id' => $division->id, 'name' => 'Concurrency fixture']);
    // Leave exactly one substitute slot for the two concurrent writers.
    $capacity = GovernanceRules::quota($division->slug)['substitute'];
    expect($capacity)->toBeGreaterThan(0);
    for ($i = 1; $i < $capacity; $i++) {
        $existing = PlayerProfile::create(['ign' => "existing-$i", 'pathway' => 'casual']);
        $existing->placements()->create(['division_id' => $division->id, 'team_id' => $team->id, 'slot' => 'substitute']);
    }
    $trace = tempnam(sys_get_temp_dir(), 'lx-race-');
    $worker = <<<'PHP'
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        [$mode, $attempt, $trace, $actor, $team, $division] = array_slice($argv, 1);
        $request = Illuminate\Http\Request::create('/');
        $request->setUserResolver(fn () => App\Models\User::findOrFail($actor));
        try {
            Illuminate\Support\Facades\DB::transaction(function () use ($mode, $attempt, $trace, $team, $division, $request) {
                $profile = new App\Models\PlayerProfile;
                $data = ['ign' => "$mode-$attempt", 'pathway' => 'casual'];
                $data += $mode === 'slot'
                    ? ['placements' => [['team_id' => $team, 'division_id' => $division, 'slot' => 'substitute']]]
                    : ['account_uid' => '000321'];
                app(App\Services\RosterData::class)->save($profile, $data);
                App\Services\ActivityLogger::record($request, 'roster', 'test.race', 'Concurrency fixture', 'player_profile', $profile->id, [], []);
                if ($attempt === 'first') {
                    file_put_contents($trace, 'locked');
                    $deadline = microtime(true) + 8;
                    do {
                        $hasWait = Illuminate\Support\Facades\DB::table('performance_schema.data_lock_waits')->exists();
                        if ($hasWait) {
                            break;
                        }
                        usleep(20000);
                    } while (microtime(true) < $deadline);
                    if (! $hasWait) {
                        throw new RuntimeException('The contender did not wait on an InnoDB lock.');
                    }
                }
            }, 3);
            echo 'committed';
        } catch (Illuminate\Validation\ValidationException $error) {
            echo 'conflict:'.array_key_first($error->errors());
        }
        PHP;

    try {
        foreach (['slot' => 'placements.0.slot', 'uid' => 'account_uid'] as $mode => $error) {
            file_put_contents($trace, '');
            $command = [PHP_BINARY, '-r', $worker, '--', $mode];
            $arguments = [$trace, (string) $id, (string) $team->id, (string) $division->id];
            $first = new Process([...$command, 'first', ...$arguments], base_path(), timeout: 15);
            $second = new Process([...$command, 'second', ...$arguments], base_path(), timeout: 15);
            $first->start();
            try {
                $deadline = microtime(true) + 8;
                while (file_get_contents($trace) !== 'locked' && $first->isRunning() && microtime(true) < $deadline) {
                    usleep(20000);
                }
                expect(file_get_contents($trace))->toBe('locked');
                $second->mustRun();
                $first->wait();
                expect($first->getOutput())->toBe('committed')
                    ->and($second->getOutput())->toBe("conflict:$error");
            } finally {
                $first->stop();
                $second->stop();
            }
        }

        expect(PlayerProfile::count())->toBe($capacity + 1)
            ->and($team->placements()->count())->toBe($capacity)
            ->and(ActivityLog::where('action', 'test.race')->count())->toBe(2);
    } finally {
        unlink($trace);
    }
});

it('serializes concurrent overlapping Scrim schedules for the same team on MySQL', function () {
    if (! getenv('LX_TEST_DISPOSABLE_MYSQL')) {
        $this->markTestSkipped('Requires the isolated MySQL CI database.');
    }

    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('lx_ci');
    $this->artisan('migrate:fresh', ['--seed' => true])->assertSuccessful();

    $actor = User::factory()->create(['role' => 'management']);
    $division = Division::query()->where('slug', 'warfare')->sole();
    $team = Team::query()->create(['division_id' => $division->id, 'name' => 'Scrim concurrency fixture']);
    $matches = collect(['first', 'second'])->map(fn (string $name) => ScrimMatch::query()->create([
        'division_id' => $division->id,
        'team_id' => $team->id,
        'status' => 'PENDING',
        'version' => 1,
        'opponent' => "Synthetic $name opponent",
    ]));
    $trace = tempnam(sys_get_temp_dir(), 'lx-scrim-race-');
    $worker = <<<'PHP'
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        [$attempt, $trace, $actor, $match] = array_slice($argv, 1);
        $actor = Illuminate\Support\Facades\Auth::loginUsingId((int) $actor);
        $request = Illuminate\Http\Request::create('/management/scrims/'.$match.'/schedule', 'PUT', [
            'version' => 1,
            'timezone' => 'Asia/Jakarta',
            'open_room_at' => '2026-12-20T20:00',
            'ends_at' => '2026-12-20T22:00',
        ]);
        $request->setUserResolver(fn () => $actor);
        $request->setLaravelSession(app('session')->driver());
        app()->instance('request', $request);
        try {
            Illuminate\Support\Facades\DB::transaction(function () use ($attempt, $trace, $request, $match): void {
                app(App\Services\CalendarProjectionEngine::class)->schedule($request, (int) $match);
                if ($attempt === 'first') {
                    file_put_contents($trace, 'locked');
                    $deadline = microtime(true) + 8;
                    do {
                        $hasWait = Illuminate\Support\Facades\DB::table('performance_schema.data_lock_waits')->exists();
                        if ($hasWait) {
                            break;
                        }
                        usleep(20000);
                    } while (microtime(true) < $deadline);
                    if (! $hasWait) {
                        throw new RuntimeException('The competing Scrim schedule did not wait on the locked team row.');
                    }
                }
            }, 3);
            echo 'committed';
        } catch (Illuminate\Validation\ValidationException $error) {
            echo 'conflict:'.array_key_first($error->errors());
        }
        PHP;

    try {
        file_put_contents($trace, '');
        $command = [PHP_BINARY, '-r', $worker, '--'];
        $first = new Process([...$command, 'first', $trace, (string) $actor->id, (string) $matches[0]->id], base_path(), timeout: 15);
        $second = new Process([...$command, 'second', $trace, (string) $actor->id, (string) $matches[1]->id], base_path(), timeout: 15);
        $first->start();
        try {
            $deadline = microtime(true) + 8;
            while (file_get_contents($trace) !== 'locked' && $first->isRunning() && microtime(true) < $deadline) {
                usleep(20000);
            }
            expect(file_get_contents($trace))->toBe('locked', $first->getErrorOutput().' '.$first->getOutput());
            $second->mustRun();
            $first->wait();
            expect($first->getOutput())->toBe('committed')
                ->and($second->getOutput())->toBe('conflict:open_room_at');
        } finally {
            $first->stop();
            $second->stop();
        }
    } finally {
        unlink($trace);
    }

    expect(CalendarEvent::query()->count())->toBe(1)
        ->and($matches[0]->fresh()->calendar_event_id)->not->toBeNull()
        ->and($matches[1]->fresh()->calendar_event_id)->toBeNull()
        ->and(ActivityLog::query()->where('action', 'scrim.schedule')->count())->toBe(1);
});

it('rejects LX migration rollbacks before any DDL and preserves the schema and records', function () {
    if (! getenv('LX_TEST_DISPOSABLE_MYSQL')) {
        $this->markTestSkipped('Requires the isolated MySQL CI database.');
    }

    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('lx_ci');
    $this->artisan('migrate:fresh', ['--seed' => true])->assertSuccessful();

    $owner = User::factory()->create(['username' => 'iRzell', 'role' => 'superadmin', 'email' => null]);
    $profile = PlayerProfile::create(['ign' => 'Rollback fixture', 'pathway' => 'casual']);
    $division = Division::where('slug', 'warfare')->sole();
    $team = Team::create(['division_id' => $division->id, 'name' => 'Scrim rollback fixture']);
    $match = ScrimMatch::create(['division_id' => $division->id, 'team_id' => $team->id, 'status' => 'BID']);
    $map = ScrimMap::create(['division_id' => $division->id, 'slug' => 'rollback-fixture', 'name' => 'Rollback Fixture', 'provenance' => 'test-only']);
    ScrimGame::create(['scrim_match_id' => $match->id, 'division_id' => $division->id, 'scrim_map_id' => $map->id, 'game_number' => 1]);
    DB::table('feature_flags')->insert(['key' => 'rollback_fixture', 'enabled' => true]);
    ActivityLog::create([
        'actor_user_id' => $owner->id, 'actor_snapshot' => ['id' => $owner->id],
        'actor_role' => 'superadmin', 'module' => 'test', 'action' => 'rollback.fixture',
        'subject_type' => 'player_profile', 'subject_id' => $profile->id,
        'summary' => 'Rollback fixture', 'changes' => ['before' => [], 'after' => []],
    ]);

    $snapshot = function (): array {
        $tables = DB::getSchemaBuilder()->getTableListing();
        sort($tables);

        return [
            'tables' => $tables,
            'users_schema' => DB::selectOne('SHOW CREATE TABLE users'),
            'migrations' => DB::table('migrations')->orderBy('id')->get()->all(),
            'users' => DB::table('users')->orderBy('id')->get()->all(),
            'roster' => DB::table('player_profiles')->orderBy('id')->get()->all(),
            'audit' => DB::table('activity_logs')->orderBy('id')->get()->all(),
            'flags' => DB::table('feature_flags')->orderBy('key')->get()->all(),
            'scrim_matches' => DB::table('scrim_matches')->orderBy('id')->get()->all(),
            'scrim_games' => DB::table('scrim_games')->orderBy('id')->get()->all(),
            'scrim_maps' => DB::table('scrim_maps')->orderBy('id')->get()->all(),
        ];
    };

    $forwardOnly = 'LX Phase 1B migrations are forward-only. Use a forward fix or restore a verified backup.';
    $attempts = [
        [['database/migrations/2026_12_06_000001_add_lx_official_content.php'], 'LX content migrations are forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_08_000001_repair_missing_sessions_table.php'], 'Session table repair is forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_08_000003_create_calendar_discord_messages.php'], 'LX Discord calendar migration is forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_08_000002_create_calendar_events.php'], 'LX calendar migration is forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_08_000001_add_description_to_sponsors.php'], 'Sponsor description migration is forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_11_000001_create_scrim_domain_tables.php'], 'Scrim domain migrations are forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_31_000001_seed_scrim_map_pools.php'], 'Scrim domain migrations are forward-only. Use a forward fix or restore a verified backup.'],
        [['database/migrations/2026_12_05_000003_create_feature_flags.php'], $forwardOnly],
        [['database/migrations/2026_12_05_000002_create_lx_foundation.php'], $forwardOnly],
        [['database/migrations/2026_12_05_000001_add_lx_access_to_users.php'], 'Cannot restore required email while accounts without emails exist.'],
    ];

    $assertRejected = function (array $paths, string $message) use ($snapshot): void {
        $before = $snapshot();
        $options = ['--step' => $paths === [] ? 4 : 0];
        if ($paths !== []) {
            $options['--path'] = $paths;
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            expect(fn () => Artisan::call('migrate:rollback', $options))->toThrow(LogicException::class, $message);
            foreach (DB::getQueryLog() as $query) {
                expect($query['query'])->not->toMatch('/^\s*(?:alter|create|drop|rename|truncate)\b/i');
            }
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        expect($snapshot())->toEqual($before);
    };

    foreach ($attempts as [$paths, $message]) {
        $assertRejected($paths, $message);
    }

    $owner->update(['email' => 'rollback-fixture@example.test']);
    $assertRejected(['database/migrations/2026_12_05_000001_add_lx_access_to_users.php'], $forwardOnly);
});
