<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\FeatureFlag;
use App\Models\FonnteConfig;
use App\Services\ActivityLogger;
use App\Services\FonnteGroupCatalog;
use App\Services\GovernanceRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class SystemController
{
    public function index()
    {
        try {
            DB::connection()->getPdo();
            $database = true;
        } catch (Throwable) {
            $database = false;
        }
        $root = Storage::disk('local')->path('');
        $avatars = Storage::disk('local')->path('roster-avatars');
        $token = $database ? FonnteConfig::query()->where('key', 'token')->value('value') : null;
        $groups = $database ? $this->fonnteGroups() : [];
        $mappings = $database ? collect(['warfare', 'detonation', 'operation'])->mapWithKeys(fn (string $slug) => [
            $slug => FonnteConfig::query()->where('key', 'target_'.$slug)->value('value'),
        ])->all() : ['warfare' => null, 'detonation' => null, 'operation' => null];

        $governance = $database ? GovernanceRules::current() : null;
        $manifest = public_path('lx-build/release.json');
        $artifact = is_readable($manifest) ? json_decode(file_get_contents($manifest), true) : [];
        $revision = static fn ($value) => is_string($value) && preg_match('/\A[a-f0-9]{40}\z/', $value) ? $value : null;

        return Inertia::render('admin/System', [
            'governance' => $governance,
            'history' => ($governance['ready'] ?? false) ? DB::table('governance_versions')
                ->where('version', '<', $governance['version'])->orderByDesc('version')->get(['version', 'created_at']) : [],
            'recentConfiguration' => $database ? ActivityLog::where('module', 'system')->latest('id')->limit(5)
                ->get(['id', 'action', 'summary', 'created_at']) : [],
            'release' => [
                'source' => $revision(config('app.revision')),
                'artifact' => $revision($artifact['revision'] ?? null),
                'deployment' => $revision(config('app.deployment_revision')),
            ],
            'diagnostics' => [
                'database' => $database, 'environment' => app()->environment(), 'debug' => (bool) config('app.debug'),
                'webp' => function_exists('imagewebp'), 'avatar_directory_exists' => is_dir($avatars),
                'avatar_storage_writable' => is_writable(is_dir($avatars) ? $avatars : $root),
            ], 'flags' => $database ? array_map(fn ($key) => ['key' => $key, 'enabled' => FeatureFlag::enabled($key)], FeatureFlag::KEYS) : [],
            'fonnte' => [
                'enabled' => $database && FonnteConfig::query()->where('key', 'enabled')->value('value') === '1',
                'groups' => $groups,
                'groups_refreshed_at' => $database ? FonnteConfig::query()->where('key', 'groups_refreshed_at')->value('value') : null,
                'targets' => $mappings,
                'token_configured' => filled($token),
            ],
        ]);
    }

    public function updateFonnte(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'warfare_target' => ['present', 'nullable', 'string', 'max:128', 'regex:/^[0-9]+(?:-[0-9]+)?@g[.]us$/'],
            'detonation_target' => ['present', 'nullable', 'string', 'max:128', 'regex:/^[0-9]+(?:-[0-9]+)?@g[.]us$/'],
            'operation_target' => ['present', 'nullable', 'string', 'max:128', 'regex:/^[0-9]+(?:-[0-9]+)?@g[.]us$/'],
            'token' => ['nullable', 'string', 'max:2048'],
        ]);
        $enabled = (bool) $data['enabled'];
        $targets = collect(['warfare', 'detonation', 'operation'])->mapWithKeys(fn (string $slug) => [$slug => $data[$slug.'_target'] ?: null])->all();
        $groups = $this->fonnteGroups();
        $groupIds = array_column($groups, 'id');
        foreach ($targets as $slug => $target) {
            if ($target !== null && ! in_array($target, $groupIds, true)) {
                throw ValidationException::withMessages([$slug.'_target' => 'Pilih grup dari daftar Fonnte yang telah diperbarui.']);
            }
        }
        $token = trim((string) ($data['token'] ?? ''));
        DB::transaction(function () use ($request, $enabled, $targets, $token): void {
            $before = ['enabled' => FonnteConfig::query()->where('key', 'enabled')->value('value') === '1'];
            FonnteConfig::query()->updateOrCreate(['key' => 'enabled'], ['value' => $enabled ? '1' : '0', 'description' => 'Fonnte send gate']);
            foreach ($targets as $slug => $target) {
                if ($target === null) {
                    FonnteConfig::query()->where('key', 'target_'.$slug)->delete();

                    continue;
                }
                FonnteConfig::query()->updateOrCreate(['key' => 'target_'.$slug], ['value' => $target, 'description' => 'Fonnte group target for '.$slug]);
            }
            if ($token !== '') {
                app(FonnteConfig::class)->setEncrypted('token', $token, 'Fonnte API token');
            }
            ActivityLogger::record($request, 'system', 'fonnte.update', 'Konfigurasi Fonnte diperbarui', 'fonnte_config', null, $before, ['enabled' => $enabled, 'targets' => $targets, 'token_configured' => $token !== '' || FonnteConfig::query()->where('key', 'token')->exists()]);
        });

        return back();
    }

    private function fonnteGroups(): array
    {
        $value = FonnteConfig::query()->where('key', 'groups')->value('value');
        $groups = json_decode((string) $value, true);

        return is_array($groups) ? array_values(array_filter($groups, fn ($group) => is_array($group)
            && preg_match('/^[0-9]+(?:-[0-9]+)?@g[.]us$/', (string) ($group['id'] ?? ''))
            && trim((string) ($group['name'] ?? '')) !== '')) : [];
    }

    public function refreshFonnteGroups(Request $request, FonnteGroupCatalog $catalog)
    {
        $count = $catalog->refresh();
        ActivityLogger::record(
            $request,
            'system',
            'fonnte.groups.refresh',
            'Daftar grup WhatsApp Fonnte diperbarui',
            'fonnte_config',
            null,
            [],
            ['group_count' => $count],
        );

        return back()->with('success', "Daftar {$count} grup Fonnte diperbarui.");
    }

    public function update(Request $request, string $flag)
    {
        abort_unless(in_array($flag, FeatureFlag::KEYS, true), 404);
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        DB::transaction(function () use ($request, $flag, $enabled) {
            $before = FeatureFlag::enabled($flag);
            FeatureFlag::updateOrCreate(['key' => $flag], ['enabled' => $enabled]);
            ActivityLogger::record($request, 'system', 'flag.update', 'Feature flag diperbarui', 'feature_flag', null, ['key' => $flag, 'enabled' => $before], ['key' => $flag, 'enabled' => $enabled]);
        });

        return back();
    }
}
