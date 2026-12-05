<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogger
{
    /** Use explicit, non-secret projections for the before/after payload. */
    public static function record(Request $request, string $module, string $action, string $summary, ?string $subjectType, ?int $subjectId, array $before, array $after): void
    {
        $actor = $request->user();
        ActivityLog::create([
            'actor_user_id' => $actor->id,
            'actor_snapshot' => ['id' => $actor->id, 'username' => $actor->username],
            'actor_role' => $actor->role->value,
            'module' => $module, 'action' => $action, 'summary' => $summary,
            'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'changes' => ['before' => $before, 'after' => $after],
            'ip_address' => $request->ip(),
        ]);
    }
}
