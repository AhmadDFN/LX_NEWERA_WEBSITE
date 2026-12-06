<?php

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

it('upgrades legacy accounts and serializes concurrent roster writes', function () {
    if (! getenv('LX_TEST_DISPOSABLE_MYSQL')) {
        $this->markTestSkipped('Requires the isolated MySQL CI database.');
    }

    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('lx_ci');
    $this->artisan('migrate:fresh', [
        '--path' => collect(glob(database_path('migrations/*.php')))
            ->filter(fn (string $path) => ! str_contains(basename($path), '2026_'))
            ->values()->all(),
        '--realpath' => true,
    ])->assertSuccessful();
    $id = DB::table('users')->insertGetId([
        'name' => 'Legacy fixture', 'email' => 'legacy-fixture@example.test',
        'password' => bcrypt('fixture-password'),
    ]);
    $this->artisan('migrate', ['--seed' => true])->assertSuccessful();
    expect(User::findOrFail($id)->username)->toBe("member-$id");

    $division = Division::where('slug', 'operation')->sole();
    $team = Team::create(['division_id' => $division->id, 'name' => 'Concurrency fixture']);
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

        expect(PlayerProfile::count())->toBe(2)
            ->and($team->placements()->count())->toBe(1)
            ->and(ActivityLog::where('action', 'test.race')->count())->toBe(2);
    } finally {
        unlink($trace);
    }
});
