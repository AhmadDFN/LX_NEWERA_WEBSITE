<?php

namespace App\Services;

use App\Models\ScrimMatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ScrimResults
{
    public function read(ScrimMatch $match): array
    {
        $json = DB::table('scrim_result_revisions')->where('scrim_match_id', $match->id)->where('version', '<=', $match->version)->orderByDesc('version')->value('games');
        $games = $json === null ? array_map(fn ($n) => ['game_number' => $n, 'status' => 'pending'], range(1, $match->series_count ?: 1)) : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $counts = array_count_values(array_column($games, 'winner'));

        return ['match_id' => $match->id, 'version' => $match->version, 'status' => $match->status, 'mode' => $match->division->slug, 'series_kind' => $match->series_kind, 'series_count' => $match->series_count, 'games' => $games, 'record' => ['wins' => $counts['lx'] ?? 0, 'losses' => $counts['opponent'] ?? 0, 'points' => array_sum(array_column($games, 'points'))]];
    }

    public function save(ScrimMatch $model, int $version, array $input, int $actor): array
    {
        return DB::transaction(function () use ($model, $version, $input, $actor) {
            $match = ScrimMatch::lockForUpdate()->findOrFail($model->id);
            abort_if($match->version !== $version, 409, 'Muat ulang hasil scrim.');
            if (! in_array($match->status, ['CONFIRMED', 'LIVE', 'COMPLETED'], true)) {
                throw ValidationException::withMessages(['status' => 'Scrim belum dikonfirmasi atau dibatalkan.']);
            }
            $games = $this->score($match, $input);
            $complete = end($games)['status'] !== 'pending';
            if ($match->status === 'COMPLETED' && ! $complete) {
                throw ValidationException::withMessages(['games' => 'Koreksi harus menyertakan hasil lengkap.']);
            }
            $existing = $match->games()->lockForUpdate()->get()->keyBy('game_number');
            if ($existing->keys()->max() > $match->series_count) {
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
            DB::table('scrim_result_revisions')->insert(['scrim_match_id' => $match->id, 'version' => $match->version, 'actor_id' => $actor, 'games' => json_encode($games, JSON_THROW_ON_ERROR), 'created_at' => now()]);

            return $this->read($match);
        });
    }

    private function score(ScrimMatch $match, array $input): array
    {
        $mode = $match->division->slug;
        $bo = $match->series_kind === 'bo';
        $count = $match->series_count;
        if (! in_array($match->series_kind, ['bo', 'fixed'], true) || $count < 1 || $count > 9 || count($input) > $count || ($bo && ($count % 2 === 0 || $mode === 'operation'))) {
            throw ValidationException::withMessages(['games' => 'Format seri tidak sesuai.']);
        }
        $number = 'required|integer|between:0,99999';
        $rules = match ($mode) {
            'warfare' => ['winner' => 'required|string|in:lx,opponent'],
            'operation' => ['placement' => 'required|integer|between:1,999', 'points' => $number],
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
