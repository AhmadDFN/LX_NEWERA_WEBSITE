<?php

namespace App\Http\Controllers;

use App\Models\ScrimMatch;
use App\Services\ScrimMatchMemberProjection;
use App\Services\ScrimTiming;
use App\Support\RolePreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class ScrimRsvpController
{
    public static function schemaReady(): bool
    {
        return Schema::hasTable('scrim_rsvps')
            && Schema::hasColumns('scrim_rsvps', ['scrim_match_id', 'user_id', 'status', 'created_at', 'updated_at'])
            && Schema::hasIndex('scrim_rsvps', ['scrim_match_id', 'user_id'], 'unique');
    }

    public function __invoke(Request $request, int $match): RedirectResponse
    {
        abort_if(RolePreview::current($request) !== null, 403);
        Gate::authorize('viewAny', ScrimMatch::class);
        $data = $request->validate(['status' => ['required', 'string', 'in:IN,TENTATIVE,OUT']]);

        abort_unless(self::schemaReady(), 503, 'RSVP sementara tidak tersedia.');

        DB::transaction(function () use ($request, $match, $data) {
            $scrim = ScrimMatch::query()->lockForUpdate()->findOrFail($match);
            $event = $scrim->calendarEvent()->lockForUpdate()->first();
            $scrim->setRelation('calendarEvent', $event);
            Gate::authorize('view', $scrim);

            $now = now('UTC');
            abort_unless($scrim->status === 'CONFIRMED'
                && ScrimMatchMemberProjection::from($scrim) !== null
                && $event->status === 'confirmed'
                && ScrimTiming::deadline($scrim)?->gt($now)
                && $event->ends_at?->gt($now), 403);

            DB::table('scrim_rsvps')->upsert([
                'scrim_match_id' => $scrim->id,
                'user_id' => $request->user()->getKey(),
                'status' => $data['status'],
                'created_at' => $now,
                'updated_at' => $now,
            ], ['scrim_match_id', 'user_id'], ['status', 'updated_at']);
        });

        return back();
    }
}
