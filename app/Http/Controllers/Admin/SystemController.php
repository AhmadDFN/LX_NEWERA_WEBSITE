<?php

namespace App\Http\Controllers\Admin;

use App\Models\FeatureFlag;
use App\Models\FonnteConfig;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        return Inertia::render('admin/System', ['diagnostics' => [
            'database' => $database, 'environment' => app()->environment(), 'debug' => (bool) config('app.debug'),
            'webp' => function_exists('imagewebp'), 'avatar_directory_exists' => is_dir($avatars),
            'avatar_storage_writable' => is_writable(is_dir($avatars) ? $avatars : $root),
        ], 'flags' => $database ? array_map(fn ($key) => ['key' => $key, 'enabled' => FeatureFlag::enabled($key)], FeatureFlag::KEYS) : [],
            'fonnte' => [
                'enabled' => $database && FonnteConfig::query()->where('key', 'enabled')->value('value') === '1',
                'target' => $database ? (FonnteConfig::query()->where('key', 'target')->value('value') ?? '120363420505019080@g.us') : '',
                'token_configured' => filled($token),
            ],
        ]);
    }

    public function updateFonnte(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'target' => ['required', 'string', 'max:128', 'regex:/^[0-9]+(?:-[0-9]+)?@g[.]us$/'],
            'token' => ['nullable', 'string', 'max:2048'],
        ]);
        $enabled = (bool) $data['enabled'];
        $target = $data['target'];
        $token = trim((string) ($data['token'] ?? ''));
        DB::transaction(function () use ($request, $enabled, $target, $token): void {
            $before = ['enabled' => FonnteConfig::query()->where('key', 'enabled')->value('value') === '1', 'target' => FonnteConfig::query()->where('key', 'target')->value('value')];
            FonnteConfig::query()->updateOrCreate(['key' => 'enabled'], ['value' => $enabled ? '1' : '0', 'description' => 'Fonnte send gate']);
            FonnteConfig::query()->updateOrCreate(['key' => 'target'], ['value' => $target, 'description' => 'WhatsApp target group']);
            if ($token !== '') {
                app(FonnteConfig::class)->setEncrypted('token', $token, 'Fonnte API token');
            }
            ActivityLogger::record($request, 'system', 'fonnte.update', 'Konfigurasi Fonnte diperbarui', 'fonnte_config', null, $before, ['enabled' => $enabled, 'target' => $target, 'token_configured' => $token !== '' || FonnteConfig::query()->where('key', 'token')->exists()]);
        });

        return back();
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
