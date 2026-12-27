<?php

namespace App\Services;

/** Turns the games of one finalized series into its result. */
class ScrimOutcome
{
    /**
     * @param  list<array<string, mixed>>|null  $games
     * @return array{result: string, for: int, against: int, points: int, placements: list<int>, played: list<int>}|null null while the series is incomplete
     */
    public static function from(?array $games, string $division, int $count): ?array
    {
        if (! $games || count($games) !== $count) {
            return null;
        }
        $for = $against = $points = 0;
        $placements = $played = [];
        foreach ($games as $game) {
            if (($game['status'] ?? null) === 'not_played') {
                continue;
            }
            if (($game['status'] ?? null) !== 'completed') {
                return null;
            }
            $played[] = $game['game_number'];
            if ($division === 'operation') {
                $points += $game['points'];
                $placements[] = $game['placement'];
            } elseif (in_array($game['winner'] ?? null, ['lx', 'opponent'], true)) {
                $game['winner'] === 'lx' ? $for++ : $against++;
            } else {
                return null;
            }
        }
        if (! $played) {
            return null;
        }
        $result = $placements ? 'points' : ($for === $against ? 'draw' : ($for > $against ? 'win' : 'loss'));

        return compact('result', 'for', 'against', 'points', 'placements', 'played');
    }

    /** @return array{result: string, score_for: ?int, score_against: ?int, points: ?int} */
    public static function summary(array $outcome): array
    {
        $points = $outcome['result'] === 'points';

        return [
            'result' => $outcome['result'],
            'score_for' => $points ? null : $outcome['for'],
            'score_against' => $points ? null : $outcome['against'],
            'points' => $points ? $outcome['points'] : null,
        ];
    }
}
