<?php

namespace App\Http\Controllers\Admin;

use App\Services\ActivityLogger;
use App\Services\SponsorLogo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class SiteContentController
{
    private const SECTIONS = [
        'legacy' => ['legacy_entries', ['phase', 'title', 'body', 'display_order', 'is_verified']],
        'achievements' => ['achievements', ['title', 'source_url', 'is_verified']],
        'sponsors' => ['sponsors', ['name', 'logo_path', 'description', 'is_active']],
    ];

    public function index(Request $request)
    {
        abort_unless(Schema::hasTable('legacy_entries'), 503, 'Jalankan migrasi konten LX terlebih dahulu.');

        return Inertia::render('admin/Content', [
            'area' => $request->routeIs('management.content.index') ? 'management' : 'superadmin',
            'sponsorDescriptionAvailable' => Schema::hasColumn('sponsors', 'description'),
            'collections' => collect(self::SECTIONS)->map(fn (array $section) => DB::table($section[0])->orderBy('id')->get(['id', ...$this->columns($section[0], $section[1])])),
        ]);
    }

    public function save(Request $request, string $section, ?int $id = null)
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        abort_unless(Schema::hasTable('legacy_entries'), 503, 'Jalankan migrasi konten LX terlebih dahulu.');
        [$table, $columns] = self::SECTIONS[$section];
        $columns = $this->columns($table, $columns);
        $approval = in_array('is_verified', $columns, true) ? 'is_verified' : 'is_active';
        $rules = match ($section) {
            'legacy' => ['phase' => 'required|string|max:100', 'title' => 'required|string|max:255', 'body' => 'required|string|max:10000', 'display_order' => 'required|integer|min:0|max:65535'],
            'achievements' => ['title' => 'required|string|max:255', 'source_url' => [Rule::requiredIf($request->boolean('is_verified')), 'nullable', 'string', 'max:2048', function ($attribute, $value, $fail) {
                $https = str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL);
                $certificate = preg_match('~^/certificates/[A-Za-z0-9_-]+\.(?:png|webp|jpe?g)$~D', $value) && is_file(public_path(ltrim($value, '/')));
                if (! $https && ! $certificate) {
                    $fail('Gunakan sumber HTTPS atau sertifikat resmi yang tersedia.');
                }
            }]],
            'sponsors' => ['name' => 'required|string|max:255', 'logo_path' => ['nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (! SponsorLogo::validPath($value)) {
                    $fail('Gunakan URL HTTPS atau path logo gambar yang diizinkan.');
                }
            }], 'description' => in_array('description', $columns, true) ? 'nullable|string|max:1000' : 'prohibited', 'logo_upload' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:2048']],
        };
        $data = $request->validate($rules + [$approval => 'required|boolean']);
        $freshLogo = null;
        if ($section === 'sponsors' && $request->hasFile('logo_upload')) {
            $freshLogo = app(SponsorLogo::class)->store($request->file('logo_upload'));
            $data['logo_path'] = $freshLogo;
        }
        unset($data['logo_upload']);
        try {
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
        } catch (Throwable $e) {
            if ($freshLogo) {
                Storage::disk('local')->delete($freshLogo);
            }
            throw $e;
        }

        return back();
    }

    private function columns(string $table, array $columns): array
    {
        return $table === 'sponsors' && ! Schema::hasColumn($table, 'description')
            ? array_values(array_diff($columns, ['description']))
            : $columns;
    }
}
