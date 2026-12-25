<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\PlayerProfile;
use App\Models\ScrimMatch;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class CommandOverviewController
{
    public function __invoke()
    {
        $settings = SiteSetting::find(1);

        return Inertia::render('admin/Overview', [
            'pendingWork' => [
                'negotiations' => Schema::hasTable('scrim_matches') && Gate::allows('create', ScrimMatch::class) ? ScrimMatch::whereNull('calendar_event_id')->whereIn('status', ['BID', 'NEGOTIABLE'])->count() : null,
                'unplaced' => PlayerProfile::where('status', 'active')->doesntHave('placements')->count(),
            ],
            'area' => 'management', 'pathways' => PlayerProfile::where('status', 'active')->selectRaw('pathway, COUNT(*) AS total')->groupBy('pathway')->pluck('total', 'pathway'),
            'divisions' => Division::withCount(['placements as active_count' => fn ($q) => $q->whereHas('playerProfile', fn ($p) => $p->where('status', 'active'))])->get(['id', 'name']),
            'recruitmentOpen' => (bool) ($settings?->recruitment_open && filled($settings->recruitment_url)),
            'recent' => ActivityLog::where('actor_role', '!=', 'superadmin')->latest('id')->limit(5)->get(['id', 'summary', 'created_at']),
        ]);
    }
}
