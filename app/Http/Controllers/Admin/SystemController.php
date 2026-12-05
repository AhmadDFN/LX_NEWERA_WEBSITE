<?php

namespace App\Http\Controllers\Admin;

use App\Models\FeatureFlag;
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

        return Inertia::render('admin/System', ['diagnostics' => [
            'database' => $database, 'environment' => app()->environment(), 'debug' => (bool) config('app.debug'),
            'webp' => function_exists('imagewebp'), 'avatar_directory_exists' => is_dir($avatars),
            'avatar_storage_writable' => is_writable(is_dir($avatars) ? $avatars : $root),
        ], 'flags' => $database ? array_map(fn ($key) => ['key' => $key, 'enabled' => FeatureFlag::enabled($key)], FeatureFlag::KEYS) : []]);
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
