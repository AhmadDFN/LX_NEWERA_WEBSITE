<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScrimMap;
use App\Models\ScrimMatch;
use App\Services\ActivityLogger;
use App\Services\ScrimMediaVault;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ScrimMapPhotoController
{
    public function index(): Response
    {
        Gate::authorize('create', ScrimMatch::class);

        return Inertia::render('Scrim/Maps', [
            'maps' => ScrimMap::activeCatalog()->with('division:id,slug')->orderBy('name')->get()
                ->map(fn (ScrimMap $map) => ['id' => $map->id, 'name' => $map->name, 'slug' => $map->slug,
                    'division' => $map->division->slug, 'photo' => $map->photoUrl()]),
        ]);
    }

    public function show(int $map, string $photo): StreamedResponse
    {
        Gate::authorize('create', ScrimMatch::class);
        ScrimMap::activeCatalog()->where('photo_id', $photo)->findOrFail($map);
        $disk = Storage::disk('local');
        $path = "scrim-maps/$photo.webp";
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, 'map.webp', ['Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request, int $map, ScrimMediaVault $vault): RedirectResponse
    {
        Gate::authorize('create', ScrimMatch::class);
        $remove = $request->isMethod('delete');
        $input = $request->validate([
            'previous' => ['present', 'nullable', 'string', 'max:255'],
            'file' => $remove ? 'prohibited' : 'required|file|mimes:jpg,jpeg,png,webp|max:8192',
        ]);
        $bytes = $remove ? null : $vault->webp($input['file'], 960);
        $next = $remove ? null : (string) Str::uuid();
        $disk = Storage::disk('local');

        try {
            $old = DB::transaction(function () use ($request, $map, $input, $bytes, $next, $disk) {
                $row = ScrimMap::activeCatalog()->lockForUpdate()->findOrFail($map);
                if ($row->photoUrl() !== $input['previous']) {
                    throw ValidationException::withMessages(['file' => 'Foto sudah berubah. Muat ulang sebelum menyimpan.']);
                }
                $old = $row->photo_id;
                if ($next) {
                    abort_unless($disk->put("scrim-maps/$next.webp", $bytes, 'private'), 503);
                }
                $row->photo_id = $next;
                $row->save();
                ActivityLogger::record($request, 'scrim', 'scrim.map.photo', $next ? 'Foto map diperbarui' : 'Ikon map dipulihkan',
                    'scrim_map', $map, ['photo' => (bool) $old], ['photo' => (bool) $next, 'slug' => $row->slug]);

                return $old;
            });
        } catch (Throwable $error) {
            if ($next) {
                $disk->delete("scrim-maps/$next.webp");
            }
            throw $error;
        }
        if ($old) {
            $disk->delete("scrim-maps/$old.webp");
        }

        return back();
    }
}
