<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\RosterAvatar;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ImportOfficialLxDataCommand extends Command
{
    protected $signature = 'lx:import-official {--portraits= : Private directory containing the original WebP files} {--dry-run : Preview changes without writing} {--apply : Apply the import after reviewing the dry run}';

    protected $description = 'Preview or import the official LX staff and historical content without publishing portraits';

    public function handle(RosterAvatar $avatars): int
    {
        $apply = (bool) $this->option('apply');
        if ($apply && $this->option('dry-run')) {
            $this->error('Choose either --dry-run or --apply.');

            return self::INVALID;
        }
        $directory = $this->option('portraits') ?: storage_path('app/private/lx-official-source');
        $source = json_decode(file_get_contents(database_path('data/lx-official-1b4.json')), true, flags: JSON_THROW_ON_ERROR);
        $written = [];
        $lines = [];

        try {
            $import = function () use ($apply, $directory, $source, $avatars, &$written, &$lines): void {
                $actor = User::where('role', UserRole::Superadmin)
                    ->when($apply, fn ($query) => $query->lockForUpdate())->sole();
                if ($actor->username !== 'iRzell' || ! $actor->is_active) {
                    throw new RuntimeException('The active reserved owner iRzell must already exist.');
                }
                $request = Request::create('/', 'POST');
                $request->setUserResolver(fn () => $actor);

                foreach ($source['staff'] as $row) {
                    $this->importStaff($row, $request, $directory, $apply, $avatars, $written, $lines);
                }

                foreach (['achievements', 'legacy', 'sponsors'] as $section) {
                    foreach ($source[$section] as $row) {
                        $this->importContent($section, $row, $request, $apply, $lines);
                    }
                }
            };

            $apply ? DB::transaction($import) : $import();
        } catch (Throwable $e) {
            foreach ($written as $path) {
                $avatars->remove($path);
            }
            $this->error($e instanceof RuntimeException && $e::class === RuntimeException::class
                ? $e->getMessage()
                : 'Import failed. Check the migrations and the active reserved owner. No database changes were committed.');

            return self::FAILURE;
        }

        foreach ($lines as $line) {
            $this->line($line);
        }
        $this->info($apply ? 'Official LX import complete.' : 'Dry run complete. Database and private storage were not changed.');

        return self::SUCCESS;
    }

    private function importStaff(array $row, Request $request, string $directory, bool $apply, RosterAvatar $avatars, array &$written, array &$lines): void
    {
        if (PlayerProfile::where('official_staff_key', $row['key'])->exists()) {
            $lines[] = 'Keep '.$row['ign'];

            return;
        }

        $account = User::query()->whereRaw('LOWER(username) = ?', [$row['key']])
            ->when($apply, fn ($query) => $query->lockForUpdate())->first();
        if ($account && ! in_array($account->role, [UserRole::Superadmin, UserRole::Management], true)) {
            throw new RuntimeException('Review the existing member account for '.$row['ign'].' before importing.');
        }

        $byIgn = PlayerProfile::where('ign', $row['ign'])->when($apply, fn ($query) => $query->lockForUpdate())->first();
        $byAccount = $account?->playerProfile()->when($apply, fn ($query) => $query->lockForUpdate())->first();
        if (($byIgn && $byAccount && ! $byIgn->is($byAccount))
            || ($byIgn?->user_id !== null && $byIgn->user_id !== $account?->id)
            || ($byIgn && ! $account && $byIgn->staff_division === null)
            || ($byAccount?->official_staff_key !== null)
            || ($byIgn?->official_staff_key !== null)) {
            throw new RuntimeException('Review the conflicting existing profile for '.$row['ign'].' before importing.');
        }
        $profile = $byAccount ?? $byIgn ?? new PlayerProfile;
        $before = $profile->only('ign', 'title', 'pathway', 'status', 'publish_consent', 'staff_division', 'staff_display_order', 'staff_is_leader', 'avatar_path', 'official_staff_key');
        $fields = ['official_staff_key' => $row['key']];
        if (! $profile->exists) {
            $fields += Arr::only($row, ['ign', 'title', 'pathway']) + [
                'user_id' => $account?->id, 'status' => $account && ! $account->is_active ? 'inactive' : 'active',
                'publish_consent' => false,
            ];
        }
        if ($profile->exists && $profile->user_id === null && $account) {
            if (($profile->status === 'active') !== $account->is_active) {
                throw new RuntimeException('Review the status mismatch before linking '.$row['ign'].'.');
            }
            $fields['user_id'] = $account->id;
        }
        foreach (['title', 'staff_division', 'staff_display_order'] as $field) {
            if ($profile->{$field} === null) {
                $fields[$field] = $row[$field];
            }
        }
        if ($profile->staff_division === null && $row['staff_is_leader']) {
            $fields['staff_is_leader'] = true;
        }

        $portrait = ! $profile->avatar_path && ! $profile->publish_consent;
        $lines[] = ($profile->exists ? 'Complete missing metadata for ' : 'Create unpublished profile for ').$row['ign']
            .($portrait ? ' with private portrait' : '');
        if ($portrait) {
            $file = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$row['file'];
            if (! is_file($file) || ! hash_equals($row['sha256'], hash_file('sha256', $file) ?: '')) {
                throw new RuntimeException('Missing or mismatched original portrait: '.$row['file']);
            }
            if ($apply) {
                $fields['avatar_path'] = $written[] = $avatars->store(new UploadedFile($file, $row['file'], test: true));
            }
        }
        if (! $apply) {
            return;
        }

        $profile->fill($fields)->save();
        ActivityLogger::record($request, 'staff', 'official.import', 'Impor profil resmi LX', 'player_profile', $profile->id, $before, $profile->only(array_keys($fields)));
    }

    private function importContent(string $section, array $row, Request $request, bool $apply, array &$lines): void
    {
        $table = $section === 'legacy' ? 'legacy_entries' : $section;
        $key = $row['key'];
        unset($row['key']);
        $existing = DB::table($table)->where('official_key', $key)->first();
        if ($existing) {
            $lines[] = 'Keep '.($row['title'] ?? $row['name']);

            return;
        }

        $matches = DB::table($table)->whereNull('official_key')->where($section === 'sponsors' ? 'name' : 'title', $row['title'] ?? $row['name'])
            ->when($section === 'achievements', fn ($query) => $query->where('source_url', $row['source_url']))
            ->limit(2)->pluck('id');
        if ($matches->count() > 1) {
            throw new RuntimeException('Review duplicate existing content for '.($row['title'] ?? $row['name']).' before importing.');
        }
        $id = $matches->first();
        $lines[] = ($id ? 'Record source for ' : 'Import ').($row['title'] ?? $row['name']);
        if (! $apply) {
            return;
        }

        $fields = ['official_key' => $key, 'updated_at' => now()];
        if ($id) {
            DB::table($table)->where('id', $id)->update($fields);
        } else {
            $fields += $row + ['created_at' => now()];
            $id = DB::table($table)->insertGetId($fields);
        }
        ActivityLogger::record($request, 'content', 'official.import', 'Impor konten resmi LX', $table, $id, [], ['official_key' => $key]);
    }
}
