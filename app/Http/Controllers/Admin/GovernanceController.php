<?php

namespace App\Http\Controllers\Admin;

use App\Models\Team;
use App\Services\ActivityLogger;
use App\Services\GovernanceRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class GovernanceController
{
    public function preview(Request $request)
    {
        return response()->json($this->proposal($request));
    }

    public function store(Request $request)
    {
        $request->validate(['token' => 'required|string|size:64']);

        return DB::transaction(function () use ($request) {
            DB::table('governance_versions')->where('version', 0)->lockForUpdate()->first();
            Team::orderBy('id')->lockForUpdate()->get(['id']);
            $proposal = $this->proposal($request);
            if (! hash_equals($proposal['token'], $request->input('token'))) {
                throw ValidationException::withMessages(['token' => 'Dampak berubah. Ulangi pratinjau.']);
            }
            $version = $proposal['version'] + 1;
            $rollback = $proposal['rollback'];
            DB::table('governance_versions')->insert([
                'version' => $version, 'rules' => json_encode($proposal['rules'], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'restored_from' => $rollback,
            ]);
            ActivityLogger::record($request, 'system', $rollback === null ? 'governance.update' : 'governance.rollback',
                $rollback === null ? "Aturan versi $version disimpan" : "Aturan versi $rollback dipulihkan sebagai versi $version",
                'governance_version', $version, $proposal['before'], $proposal['rules']);

            return response()->json(['version' => $version]);
        });
    }

    private function proposal(Request $request): array
    {
        $data = $request->validate(['version' => 'required|integer|min:0', 'rollback' => 'sometimes|integer|min:0|lt:version']);
        $current = GovernanceRules::current();
        $version = (int) $data['version'];
        if (! $current['ready'] || $version !== $current['version']) {
            throw ValidationException::withMessages(['version' => 'Versi tidak tersedia. Muat ulang halaman.']);
        }
        $rollback = isset($data['rollback']) ? (int) $data['rollback'] : null;
        $candidate = $rollback === null ? $request->input('rules') : json_decode((string) DB::table('governance_versions')
            ->where('version', $rollback)->value('rules'), true);
        $rules = Validator::make(['rules' => $candidate], [
            'rules' => 'required|array:warfare,detonation,operation,interval,deadline',
            'rules.interval' => 'required|integer:strict|between:1,1440',
            'rules.deadline' => 'required|string|in:open_room,start_game',
            'rules.warfare' => 'required|array:starter,substitute',
            'rules.detonation' => 'required|array:starter,substitute',
            'rules.operation' => 'required|array:starter,substitute',
        ])->validate()['rules'];
        $before = $current['rules'];
        $divisions = ['warfare', 'detonation', 'operation'];
        foreach ($divisions as $slug) {
            Validator::make($rules[$slug], [
                'starter' => 'required|integer:strict|between:1,1000',
                'substitute' => 'required|integer:strict|between:0,1000',
            ])->validate();
        }
        if ($before == $rules) {
            throw ValidationException::withMessages(['rules' => 'Aturan belum berubah.']);
        }
        $impact = [];
        foreach (Team::with('division')->withCount([
            'placements as starters' => fn ($query) => $query->where('slot', 'starter'),
            'placements as substitutes' => fn ($query) => $query->where('slot', 'substitute'),
        ])->orderBy('id')->get() as $team) {
            $slug = $team->division->slug;
            if (! in_array($slug, $divisions, true) || $before[$slug] == $rules[$slug]) {
                continue;
            }
            $impact[] = [
                'id' => $team->id, 'name' => $team->name, 'division' => $slug,
                'starter' => $team->starters, 'substitute' => $team->substitutes,
                'over' => $team->starters > $rules[$slug]['starter'] || $team->substitutes > $rules[$slug]['substitute'],
            ];
        }
        $proposal = compact('version', 'rollback', 'before', 'rules', 'impact');
        $proposal['token'] = hash_hmac('sha256', json_encode([$request->user()->id, $proposal], JSON_THROW_ON_ERROR), app('encrypter')->getKey());

        return $proposal;
    }
}
