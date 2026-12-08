<?php

namespace App\Http\Controllers\Admin;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SiteContentController
{
    private const SECTIONS = [
        'legacy' => ['legacy_entries', ['phase', 'title', 'body', 'display_order', 'is_verified']],
        'achievements' => ['achievements', ['title', 'source_url', 'is_verified']],
        'sponsors' => ['sponsors', ['name', 'logo_path', 'is_active']],
    ];

    public function index(Request $request)
    {
        abort_unless(Schema::hasTable('legacy_entries'), 503, 'Jalankan migrasi konten LX terlebih dahulu.');

        return Inertia::render('admin/Content', [
            'area' => $request->routeIs('management.content.index') ? 'management' : 'superadmin',
            'collections' => collect(self::SECTIONS)->map(fn (array $section) => DB::table($section[0])->orderBy('id')->get(['id', ...$section[1]])),
        ]);
    }

    public function save(Request $request, string $section, ?int $id = null)
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        abort_unless(Schema::hasTable('legacy_entries'), 503, 'Jalankan migrasi konten LX terlebih dahulu.');
        [$table, $columns] = self::SECTIONS[$section];
        $approval = in_array('is_verified', $columns, true) ? 'is_verified' : 'is_active';
        $rules = match ($section) {
            'legacy' => ['phase' => 'required|string|max:100', 'title' => 'required|string|max:255', 'body' => 'required|string|max:10000', 'display_order' => 'required|integer|min:0|max:65535'],
            'achievements' => ['title' => 'required|string|max:255', 'source_url' => [Rule::requiredIf($request->boolean('is_verified')), 'nullable', 'url:https', 'max:2048']],
            'sponsors' => ['name' => 'required|string|max:255', 'logo_path' => 'nullable|url:https|max:255'],
        };
        $data = $request->validate($rules + [$approval => 'required|boolean']);
        DB::transaction(function () use ($request, $section, $id, $table, $columns, $data): void {
            $before = $id ? (array) DB::table($table)->lockForUpdate()->find($id, $columns) : [];
            abort_if($id && ! $before, 404);
            $fields = $data + ['updated_at' => now()];
            if ($id) {
                DB::table($table)->where('id', $id)->update($fields);
            } else {
                $id = DB::table($table)->insertGetId($fields + ['created_at' => now()]);
            }
            ActivityLogger::record($request, 'content', 'content.save', 'Konten publik diperbarui', $section, $id, $before, $data);
        });

        return back();
    }
}
