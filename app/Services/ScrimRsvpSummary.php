<?php

namespace App\Services;

use App\Http\Controllers\ScrimRsvpController;
use App\Models\ScrimMatch;
use App\Support\RolePreview;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ScrimRsvpSummary
{
    /**
     * Response totals for the matches the current actor can still answer.
     *
     * @param  Collection<int, ScrimMatch>  $matches
     * @return array<int, array{mine: ?string, counts: array{IN: int, TENTATIVE: int, OUT: int}}>
     */
    public static function for(Request $request, Collection $matches, CarbonImmutable $now): array
    {
        $ids = $matches->filter(fn (ScrimMatch $match) => $match->status === 'CONFIRMED'
            && $match->calendarEvent?->status === 'confirmed'
            && $match->calendarEvent->ends_at?->gt($now)
            && ScrimTiming::deadline($match)?->gt($now)
            && ScrimMatchMemberProjection::from($match) !== null
            && Gate::allows('view', $match))->map(fn (ScrimMatch $match) => $match->id)->values()->all();

        if (! $ids || RolePreview::current($request) || ! ScrimRsvpController::schemaReady()) {
            return [];
        }

        $responses = array_fill_keys($ids, ['mine' => null, 'counts' => ['IN' => 0, 'TENTATIVE' => 0, 'OUT' => 0]]);
        $totals = DB::table('scrim_rsvps')->whereIn('scrim_match_id', $ids)
            ->select('scrim_match_id', 'status')
            ->selectRaw('COUNT(*) AS total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine', [$request->user()->id])
            ->groupBy('scrim_match_id', 'status')->get();

        foreach ($totals as $row) {
            if (! isset($responses[$row->scrim_match_id]['counts'][$row->status])) {
                continue;
            }
            $responses[$row->scrim_match_id]['counts'][$row->status] = (int) $row->total;
            if ($row->mine) {
                $responses[$row->scrim_match_id]['mine'] = $row->status;
            }
        }

        return $responses;
    }
}
