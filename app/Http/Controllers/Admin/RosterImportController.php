<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\FeatureFlag;
use App\Models\PlayerProfile;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GovernanceRules;
use App\Services\RosterData;
use App\Services\RosterWorkbook;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RosterImportController
{
    public function index(Request $request)
    {
        return Inertia::render('admin/Import', ['preview' => $request->session()->get('roster_import_preview'), 'headers' => RosterWorkbook::HEADERS, 'enabled' => FeatureFlag::enabled('roster_import')]);
    }

    public function template()
    {
        abort_unless(class_exists(\ZipArchive::class), 503, 'Ekstensi PHP ZIP diperlukan.');

        return response(RosterWorkbook::write([RosterWorkbook::HEADERS]), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="lx-roster-template.xlsx"',
        ]);
    }

    public function store(Request $request, RosterData $rules)
    {
        abort_unless(FeatureFlag::enabled('roster_import'), 403);
        abort_unless(class_exists(\ZipArchive::class) && class_exists(\DOMDocument::class), 503, 'Ekstensi PHP ZIP dan DOM diperlukan.');
        $request->validate(['workbook' => ['required', 'file', 'extensions:xlsx', 'max:5120'], 'commit' => ['sometimes', 'boolean']], [
            'workbook.required' => 'Pilih file roster terlebih dahulu.',
            'workbook.extensions' => 'Simpan sebagai Excel (.xlsx) lalu pilih kembali.',
            'workbook.max' => 'Ukuran melebihi 5 MB. Pisahkan data ke beberapa file.',
            'workbook.uploaded' => 'Unggahan gagal. Periksa ukuran file dan koneksi.',
        ]);
        $path = $request->file('workbook')->getRealPath();
        $hash = hash_file('sha256', $path);
        $payloadHash = hash('sha256', (string) file_get_contents($path));
        if ($request->boolean('commit') && ($request->session()->get('roster_import_hash') !== $hash || ! hash_equals($payloadHash, (string) $request->session()->get('roster_import_payload_hash', '')))) {
            throw ValidationException::withMessages(['workbook' => 'Preview ulang file yang sama sebelum menyimpan.']);
        }
        $approvedManifest = $request->boolean('commit') ? $request->session()->get('roster_import_targets') : null;
        if ($request->boolean('commit') && ! is_array($approvedManifest)) {
            throw ValidationException::withMessages(['workbook' => 'Target pratinjau tidak tersedia. Lakukan pratinjau ulang.']);
        }
        $request->session()->forget(['roster_import_hash', 'roster_import_payload_hash', 'roster_import_targets', 'roster_import_preview']);
        $rows = RosterWorkbook::read($path);
        if (! $rows) {
            throw ValidationException::withMessages(['workbook' => 'Workbook tidak berisi baris data.']);
        }
        if (! $request->boolean('commit')) {
            $batch = $this->prepare($rows, $rules);
            $manifest = $this->resolveTargets($rows);
            $impact = $this->validateCapacity($batch);
            $request->session()->put('roster_import_hash', $hash);
            $request->session()->put('roster_import_payload_hash', $payloadHash);
            $request->session()->put('roster_import_targets', ['targets' => $manifest, 'impact' => $impact]);
            $request->session()->flash('roster_import_preview', collect($batch)->map(fn ($row, $index) => ['line' => $index, 'ign' => $row['ign'], 'pathway' => $row['pathway'], 'status' => $row['status'], 'consent' => (bool) $row['publish_consent'],
                'teams' => $impact[$index] ?? []])->values()->all());

            return back();
        }
        $batch = $this->prepare($rows, $rules);
        $line = null;
        try {
            DB::transaction(function () use ($batch, $rules, $request, $rows, $approvedManifest, &$line) {
                $freshManifest = $this->resolveTargets($rows, true);
                if ($freshManifest !== ($approvedManifest['targets'] ?? null)) {
                    throw ValidationException::withMessages(['workbook' => 'Akun atau tim tujuan berubah sejak pratinjau. Lakukan pratinjau ulang.']);
                }
                $batch = $this->prepare($rows, $rules);
                if ($this->validateCapacity($batch, true) !== ($approvedManifest['impact'] ?? null)) {
                    throw ValidationException::withMessages(['workbook' => 'Dampak kapasitas berubah. Lakukan pratinjau ulang.']);
                }
                foreach ($batch as $line => $row) {
                    $profile = new PlayerProfile;
                    if ($row['user_id']) {
                        $user = User::query()->lockForUpdate()->findOrFail($row['user_id']);
                        abort_unless($user->role === UserRole::User, 403);
                        $profile->user_id = $user->id;
                    }
                    unset($row['user_id']);
                    $rules->save($profile, $row);
                    ActivityLogger::record($request, 'roster', 'import.create', 'Profil dibuat lewat impor', 'player_profile', $profile->id, [], $rules->snapshot($profile));
                }
            }, 3);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(isset($e->errors()['workbook']) ? ['workbook' => $e->errors()['workbook']] : (str_starts_with((string) array_key_first($e->errors()), 'rows.') ? $e->errors() : $this->rowErrors($line, $e)));
        } catch (QueryException) {
            throw ValidationException::withMessages(['rows.'.$line.'.conflict' => 'Data bentrok dengan perubahan terbaru; tidak ada baris tersimpan.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => count($batch).' profil baru berhasil ditambahkan ke roster.']);

        return redirect($request->header('X-Inertia') ? '/management/roster' : '/management/players');
    }

    private function resolveTargets(array $rows, bool $lock = false): array
    {
        $manifest = [];
        foreach ($rows as $line => $values) {
            $data = array_combine(RosterWorkbook::HEADERS, $values);
            $username = strtolower(trim($data['username']));
            if ($username !== '') {
                $query = User::query()->whereRaw('LOWER(username) = ?', [$username]);
                if ($lock) {
                    $query->lockForUpdate();
                }
                $user = $query->first();
                if ($user && $user->role !== UserRole::User) {
                    throw ValidationException::withMessages(['workbook' => 'Akun atau tim tujuan berubah sejak pratinjau. Lakukan pratinjau ulang.']);
                }
                $manifest['users'][$line] = ['username' => $username, 'id' => $user?->id];
            }
            foreach (['warfare', 'detonation', 'operation'] as $slug) {
                $name = trim($data[$slug.'_team']);
                if ($name === '') {
                    continue;
                }
                $query = Team::query()->where('name', $name)->whereHas('division', fn ($q) => $q->where('slug', $slug));
                if ($lock) {
                    $query->lockForUpdate();
                }
                $team = $query->with('division:id,slug')->first();
                if (! $team) {
                    throw ValidationException::withMessages(['workbook' => 'Akun atau tim tujuan berubah sejak pratinjau. Lakukan pratinjau ulang.']);
                }
                $manifest['teams'][$line][$slug] = ['name' => $name, 'team_id' => $team->id, 'division_id' => $team->division_id];
            }
        }

        return $manifest;
    }

    private function prepare(array $rows, RosterData $rules): array
    {
        $batch = $errors = $seen = [];
        foreach ($rows as $line => $values) {
            $input = array_combine(RosterWorkbook::HEADERS, $values);
            $input['username'] = strtolower($input['username']);
            $account = $input['username'] !== '' ? User::whereRaw('LOWER(username) = ?', [$input['username']])->first() : null;
            abort_if($account && $account->role !== UserRole::User, 403);
            if ($input['username'] !== '' && (! $account || $account->playerProfile()->exists())) {
                $errors['rows.'.$line.'.username'] = 'Gunakan akun user yang belum memiliki profil.';
            }
            foreach (['ign', 'account_uid', 'username'] as $key) {
                $v = mb_strtolower($input[$key]);
                if ($v === '') {
                    continue;
                }
                if (isset($seen[$key][$v])) {
                    $errors['rows.'.$line.'.'.$key] = 'Duplikat baris '.$seen[$key][$v].'.';
                } else {
                    $seen[$key][$v] = $line;
                }
            }
            foreach (['publish_consent', 'is_vehicle_user'] as $key) {
                $input[$key] = $input[$key] === '' ? '0' : $input[$key];
            }
            foreach (['primary_role', 'account_uid'] as $key) {
                $input[$key] = $input[$key] === '' ? null : $input[$key];
            }
            foreach (['secondary_roles', 'vehicle_specialties'] as $key) {
                $input[$key] = $input[$key] === '' ? [] : array_map('trim', explode('|', $input[$key]));
            }
            $input['placements'] = [];
            $modes = [];
            foreach (['warfare', 'detonation', 'operation'] as $mode) {
                $name = $input[$mode.'_team'];
                $slot = $input[$mode.'_slot'];
                $code = $mode === 'warfare' ? $input['warfare_squad'] : '';
                if ($name === '' && $slot === '' && $code === '') {
                    continue;
                }
                $team = Team::where('name', $name)->whereHas('division', fn ($q) => $q->where('slug', $mode))->first();
                if (! $team) {
                    $errors['rows.'.$line.'.'.$mode.'_team'] = 'Tim tidak ditemukan dalam mode ini.';

                    continue;
                }
                $modes[] = $mode;
                $input['placements'][] = ['division_id' => $team->division_id, 'team_id' => $team->id, 'slot' => $slot, 'squad_code' => $code === '' ? null : $code];
            }
            try {
                $batch[$line] = $rules->validate($input) + ['user_id' => $account?->id];
            } catch (ValidationException $e) {
                $errors += $this->rowErrors($line, $e, $modes);
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $batch;
    }

    private function validateCapacity(array $batch, bool $latest = false): array
    {
        $errors = $teams = $counts = $quotas = $impact = [];
        foreach ($batch as $line => $row) {
            foreach ($row['placements'] as $i => $placement) {
                $id = $placement['team_id'];
                if (! isset($counts[$id])) {
                    $team = Team::with('division')->findOrFail($id);
                    $teams[$id] = $team;
                    $counts[$id] = $team->placements()->when($latest, fn ($query) => $query->lockForUpdate())
                        ->pluck('slot')->countBy()->all();
                }
                $team = $teams[$id];
                $slug = $team->division->slug;
                $quota = $quotas[$slug] ??= GovernanceRules::quota($slug);
                $slot = $placement['slot'];
                if (RosterData::blocksPlacement($counts[$id], $quota, $slot)) {
                    $errors['rows.'.$line.'.placements.'.$i.'.slot'] = $slug.'_slot · '.$team->name.' penuh atau melebihi kuota. Pilih tim lain.';
                }
                $before = $counts[$id][$slot] ?? 0;
                $after = $counts[$id][$slot] = $before + 1;
                $squad = $slug === 'warfare' ? ' · Skuad '.($placement['squad_code'] ?? '—') : '';
                $impact[$line][] = ucfirst($slug)." · {$team->name} · $slot $before → $after/{$quota[$slot]}".$squad;
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $impact;
    }

    private function rowErrors(?int $line, ValidationException $e, array $modes = []): array
    {
        $out = [];
        foreach ($e->errors() as $field => $messages) {
            $column = explode('.', $field)[0];
            if (preg_match('/^placements\.(\d+)\.(\w+)$/', $field, $match) && isset($modes[$match[1]])) {
                $column = $modes[$match[1]].'_'.match ($match[2]) {
                    'slot' => 'slot', 'squad_code' => 'squad', default => 'team',
                };
            }
            $out['rows.'.$line.'.'.$column] = match ($column) {
                'pathway' => 'Pilih competitive, trial atau casual.',
                'status' => 'Pilih active atau inactive.',
                'publish_consent','is_vehicle_user' => 'Isi 1 untuk ya atau 0 untuk tidak.',
                'ign' => 'Isi IGN unik, maksimal 100 karakter. Edit pemain lama melalui Kelola Roster.',
                'account_uid' => 'Gunakan UID unik dalam format teks, maksimal 100 karakter.',
                'primary_role','secondary_roles' => 'Gunakan '.implode(', ', RosterData::CLASSES).'. Pisahkan role tambahan dengan | tanpa pengulangan.',
                'vehicle_specialties' => 'Isi is_vehicle_user dengan 1 dan pilih kendaraan dari Petunjuk tanpa pengulangan. Pisahkan dengan |.',
                'warfare_slot','detonation_slot','operation_slot' => 'Pilih starter atau substitute untuk tim ini.',
                'warfare_squad' => 'Gunakan maksimal 32 karakter.',
                default => $messages,
            };
        }

        return $out;
    }
}
