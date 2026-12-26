<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('applies every LX migration once on an isolated empty SQLite database', function () {
    if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
        $this->markTestSkipped('SQLite memory only.');
    }

    config(['database.connections.imp09' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
    ]]);
    $db = DB::connection('imp09');
    $schema = Schema::connection('imp09');
    expect($schema->hasTable('migrations'))->toBeFalse();
    $this->artisan('migrate', ['--database' => 'imp09'])->assertSuccessful();
    $files = collect(glob(database_path('migrations/*.php')))->map(fn ($file) => basename($file, '.php'))->sort()->values()->all();
    expect($db->table('migrations')->orderBy('migration')->pluck('migration')->all())->toBe($files)
        ->and($db->scalar('PRAGMA foreign_keys'))->toBe(1)
        ->and($db->select('PRAGMA foreign_key_check'))->toBeEmpty()
        ->and($db->table('governance_versions')->where('version', 0)->count())->toBe(1)
        ->and($schema->hasIndex('scrim_rsvps', ['scrim_match_id', 'user_id'], 'unique'))->toBeTrue()
        ->and($schema->hasIndex('scrim_result_revisions', ['scrim_match_id', 'version'], 'unique'))->toBeTrue()
        ->and($schema->hasIndex('scrim_contacts', ['scrim_match_id', 'position'], 'unique'))->toBeTrue()
        ->and($schema->hasColumns('scrim_matches', ['start_interval_minutes', 'rsvp_deadline']))->toBeTrue()
        ->and($schema->hasColumns('scrim_media', ['visibility', 'approved_by', 'approved_at']))->toBeTrue();
});
