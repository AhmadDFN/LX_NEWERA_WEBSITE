<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\PlayerProfile;
use App\Services\RosterAvatar;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class RestoreOfficialAvatarsCommand extends Command
{
    protected $signature = 'lx:restore-official-avatars {--portraits= : Directory of verified original portraits} {--apply : Restore missing files after reviewing the default dry run}';

    protected $description = 'Restore missing original imported avatars without changing profile data or consent';

    public function handle(RosterAvatar $avatars): int
    {
        $directory = realpath((string) $this->option('portraits'));
        $root = realpath((string) config('filesystems.disks.local.root'));
        $app = realpath(base_path());
        if (! $this->option('portraits') || ! $directory || ! is_dir($directory) || ! $root || ! is_dir($root)
            || $root === $app || str_starts_with($root, $app.DIRECTORY_SEPARATOR)
            || $directory === $app || str_starts_with($directory, $app.DIRECTORY_SEPARATOR)) {
            $this->error('Create and configure persistent private storage and provide a private source directory outside the application checkout.');

            return self::FAILURE;
        }

        $source = collect(json_decode(file_get_contents(database_path('data/lx-official-1b4.json')), true, flags: JSON_THROW_ON_ERROR)['staff'])->keyBy('key');
        $disk = Storage::disk('local');
        $pending = [];
        $blocked = 0;
        foreach (PlayerProfile::whereNotNull('official_staff_key')->whereNotNull('avatar_path')->get() as $profile) {
            if ($disk->exists($profile->avatar_path)) {
                continue;
            }
            $row = $source->get($profile->official_staff_key);
            $path = $profile->avatar_path;
            $original = ActivityLog::where('subject_type', 'player_profile')->where('subject_id', $profile->id)
                ->where('action', 'official.import')->get()->contains(fn ($log) => data_get($log->changes, 'after.avatar_path') === $path);
            $file = $row ? $directory.DIRECTORY_SEPARATOR.$row['file'] : null;
            if (! $original || ! preg_match('~^roster-avatars/('.RosterAvatar::PUBLIC_FILENAME.')$~D', $path)
                || ! $file || ! is_file($file) || ! hash_equals($row['sha256'], hash_file('sha256', $file) ?: '')) {
                $this->warn('Manual review required: '.$profile->ign);
                $blocked++;

                continue;
            }
            $pending[] = [$profile->id, $path, $file, $row['sha256']];
            $this->line('Restore original: '.$profile->ign);
        }
        $this->info('Eligible: '.count($pending).'; manual review: '.$blocked);
        if ($blocked > 0) {
            return self::FAILURE;
        }
        if (! $this->option('apply')) {
            $this->info('Dry run only. No writes.');

            return self::SUCCESS;
        }

        $restored = 0;
        try {
            foreach ($pending as [$id, $path, $file, $checksum]) {
                DB::transaction(function () use ($id, $path, $file, $checksum, $disk, $avatars, &$restored): void {
                    $profile = PlayerProfile::query()->lockForUpdate()->findOrFail($id);
                    if ($profile->avatar_path !== $path || $disk->exists($path)) {
                        return;
                    }
                    if (! hash_equals($checksum, hash_file('sha256', $file) ?: '')) {
                        throw new RuntimeException('Source changed during recovery.');
                    }
                    $temporary = $avatars->store(new UploadedFile($file, basename($file), test: true));
                    try {
                        if (! $disk->move($temporary, $path)) {
                            throw new RuntimeException('Unable to restore private avatar.');
                        }
                        $restored++;
                    } finally {
                        $avatars->remove($temporary);
                    }
                });
            }
        } catch (Throwable $e) {
            $this->error('Recovery stopped after '.$restored.' restored files. Inspect storage and retry dry run.');

            return self::FAILURE;
        }

        $this->info('Restored: '.$restored.'; profile data and publication consent unchanged.');

        return self::SUCCESS;
    }
}
