<?php

namespace App\Services;

use App\Models\ScrimMatch;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ScrimResults
{
    public function read(ScrimMatch $match): array
    {
        $revision = $this->revisions($match)->first();
        $json = $revision?->games;
        $games = $json === null ? array_map(fn ($n) => ['game_number' => $n, 'status' => 'pending'], range(1, $match->series_count ?: 1)) : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $counts = array_count_values(array_column($games, 'winner'));

        return ['finalized' => $revision?->finalized_at !== null, 'match_id' => $match->id, 'version' => $match->version, 'status' => $match->status, 'mode' => $match->division->slug, 'series_kind' => $match->series_kind, 'series_count' => $match->series_count, 'games' => $games, 'record' => ['wins' => $counts['lx'] ?? 0, 'losses' => $counts['opponent'] ?? 0, 'points' => array_sum(array_column($games, 'points'))]];
    }

    private function revisions(ScrimMatch $match): Builder
    {
        return DB::table('scrim_result_revisions')->where('scrim_match_id', $match->id)
            ->where('version', '<=', $match->version)->orderByDesc('version');
    }

    public function history(ScrimMatch $match): array
    {
        $page = $this->revisions($match)->paginate(10, ['version', 'created_at', 'reason', 'finalized_at', 'games']);

        return ['page' => $page->currentPage(), 'last' => $page->lastPage(), 'data' => $page->getCollection()->map(function ($row) {
            $row->games = json_decode($row->games, true, 512, JSON_THROW_ON_ERROR);

            return $row;
        })];
    }

    public function finalize(ScrimMatch $model, int $version, int $actor): array
    {
        return DB::transaction(function () use ($model, $version, $actor) {
            $match = ScrimMatch::lockForUpdate()->findOrFail($model->id);
            abort_if($match->version !== $version || $match->status !== 'COMPLETED', 409);
            $revision = $this->revisions($match)->lockForUpdate()->first();
            abort_if(! $revision || $revision->finalized_at, 409);
            $games = json_decode($revision->games, true, 512, JSON_THROW_ON_ERROR);
            $input = [];
            foreach ($games as $game) {
                if (($game['status'] ?? null) !== 'completed') {
                    continue;
                }
                unset($game['status']);
                if ($match->division->slug === 'detonation') {
                    unset($game['winner']);
                }
                $input[] = $game;
            }
            $scored = $this->score($match, $input);
            if (! ($scored == $games) || end($scored)['status'] === 'pending') {
                throw ValidationException::withMessages(['games' => 'Periksa kembali hasil seri sebelum finalisasi.']);
            }
            DB::table('scrim_result_revisions')->where('id', $revision->id)
                ->update(['finalized_at' => now(), 'finalized_by' => $actor]);
            $match->update(['version' => $version + 1]);

            return $this->read($match);
        });
    }

    public function save(ScrimMatch $model, int $version, array $input, int $actor, ?string $reason = null): array
    {
        return DB::transaction(function () use ($model, $version, $input, $actor, $reason) {
            $match = ScrimMatch::lockForUpdate()->findOrFail($model->id);
            abort_if($match->version !== $version, 409, 'Muat ulang hasil scrim.');
            if (! in_array($match->status, ['CONFIRMED', 'LIVE', 'COMPLETED'], true)) {
                throw ValidationException::withMessages(['status' => 'Scrim belum dikonfirmasi atau dibatalkan.']);
            }
            if ($match->status === 'COMPLETED') {
                Validator::make(['reason' => trim($reason ?? '')], ['reason' => 'required|string|max:500'],
                    ['reason.required' => 'Alasan koreksi wajib diisi.'])->validate();
            }
            // Zenaf reports the number of games played when the room closes.
            if ($match->series_kind === 'zenaf') {
                $match->series_count = count($input);
            }
            $games = $this->score($match, $input);
            $complete = end($games)['status'] !== 'pending';
            if ($match->status === 'COMPLETED' && ! $complete) {
                throw ValidationException::withMessages(['games' => 'Koreksi harus menyertakan hasil lengkap.']);
            }
            $existing = $match->games()->lockForUpdate()->get()->keyBy('game_number');
            if ($match->series_kind === 'zenaf') {
                $match->games()->where('game_number', '>', $match->series_count)
                    ->update(['status' => 'not_played', 'version' => DB::raw('version + 1')]);
            } elseif ($existing->keys()->max() > $match->series_count) {
                throw ValidationException::withMessages(['games' => 'Jumlah gim tidak sesuai seri.']);
            }
            foreach ($games as $game) {
                $row = $existing->get($game['game_number']);
                if (! $row) {
                    $match->games()->create(['division_id' => $match->division_id, 'game_number' => $game['game_number'], 'status' => $game['status']]);
                } else {
                    $row->update(['status' => $game['status'], 'version' => $row->version + 1]);
                }
            }
            if ($complete && $match->calendar_event_id) {
                $event = $match->calendarEvent()->lockForUpdate()->firstOrFail();
                abort_if($event->status === 'cancelled', 409);
                if ($event->status !== 'completed') {
                    $event->update(['status' => 'completed', 'version' => $event->version + 1]);
                }
            }
            $match->update(['status' => $complete ? 'COMPLETED' : 'LIVE', 'version' => $version + 1]);
            DB::table('scrim_result_revisions')->insert(['scrim_match_id' => $match->id, 'version' => $match->version, 'actor_id' => $actor, 'reason' => $reason, 'games' => json_encode($games, JSON_THROW_ON_ERROR), 'created_at' => now()]);

            return $this->read($match);
        });
    }

    private function score(ScrimMatch $match, array $input): array
    {
        $mode = $match->division->slug;
        $bo = $match->series_kind === 'bo';
        $count = $match->series_count;
        $zenaf = $mode === 'operation' && $match->series_kind === 'zenaf';
        if ((! $zenaf && ! in_array($match->series_kind, ['bo', 'fixed'], true)) || $count < 1 || $count > 9 || count($input) > $count || ($bo && ($count % 2 === 0 || $mode === 'operation'))) {
            throw ValidationException::withMessages(['games' => 'Format seri tidak sesuai.']);
        }
        $number = 'required|integer|between:0,99999';
        $rules = match ($mode) {
            'warfare' => ['winner' => 'required|string|in:lx,opponent'],
            'operation' => ['placement' => $zenaf ? 'required|integer|between:1,6' : 'required|integer|between:1,999', 'points' => $number],
            'detonation' => ['lx_rounds' => $number, 'opponent_rounds' => $number],
            default => throw ValidationException::withMessages(['games' => 'Divisi tidak didukung.']),
        };
        $wins = ['lx' => 0, 'opponent' => 0];
        $games = [];
        for ($i = 0; $i < $count; $i++) {
            $decided = $bo && max($wins) > intdiv($count, 2);
            $game = ['game_number' => $i + 1];
            if (! isset($input[$i])) {
                $games[] = $game + ['status' => $decided ? 'not_played' : 'pending'];

                continue;
            }
            $row = $input[$i];
            if ($decided || (int) $row['game_number'] !== $i + 1 || array_diff_key($row, $rules, $game)) {
                throw ValidationException::withMessages(["games.$i" => 'Urutan atau kolom hasil tidak sesuai.']);
            }
            Validator::make($row, $rules)->validate();
            foreach ($rules as $key => $rule) {
                $game[$key] = $key === 'winner' ? $row[$key] : (int) $row[$key];
            }
            if ($mode === 'detonation') {
                if ($game['lx_rounds'] === $game['opponent_rounds']) {
                    throw ValidationException::withMessages(["games.$i" => 'Skor ronde tidak boleh seri.']);
                }
                $game['winner'] = $game['lx_rounds'] > $game['opponent_rounds'] ? 'lx' : 'opponent';
            }
            if (isset($game['winner'])) {
                $wins[$game['winner']]++;
            }
            $games[] = $game + ['status' => 'completed'];
        }

        return $games;
    }
}
