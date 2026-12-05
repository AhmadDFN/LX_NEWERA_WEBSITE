<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\RolePreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityLogController
{
    public function index(Request $request)
    {
        $full = RolePreview::effective($request) === UserRole::Superadmin;
        $filter = $request->validate(['tab' => ['nullable', 'in:all,superadmin,management'], 'actor' => ['required_if:tab,management', 'nullable', 'integer', 'min:1']]);
        $tab = $filter['tab'] ?? 'all';
        abort_if(! $full && $tab !== 'all', 403);
        $filters = $request->validate(['module' => ['nullable', 'string', 'max:64'], 'action' => ['nullable', 'string', 'max:80']]);
        $query = $this->visible($request);
        foreach (array_filter($filters) as $field => $value) {
            $query->where($field, $value);
        }
        if ($tab === 'superadmin') {
            $query->where('actor_role', 'superadmin');
        } elseif ($tab === 'management') {
            $query->where('actor_role', 'management')->where('actor_snapshot->id', (int) $filter['actor']);
        }
        $actors = [];
        if ($full) {
            foreach (ActivityLog::query()->where('actor_role', 'management')->select('actor_snapshot')->distinct()->cursor() as $entry) {
                $actors[$entry->actor_snapshot['id']] = $entry->actor_snapshot;
            }
            foreach (User::query()->where('role', 'management')->get(['id', 'username']) as $actor) {
                $actors[$actor->id] = $actor->only('id', 'username');
            }
        }

        return Inertia::render('admin/Logs', [
            'logs' => $query->latest('id')->paginate(25)->withQueryString(), 'full' => $full,
            'actors' => array_values($actors), 'tab' => $tab, 'actor' => $filter['actor'] ?? null, 'base' => '/'.$request->segment(1).'/logs', 'filters' => $filters,
        ]);
    }

    public function show(Request $request, int $log)
    {
        return response()->json($this->visible($request)->findOrFail($log));
    }

    private function visible(Request $request): Builder
    {
        $query = ActivityLog::query();

        return RolePreview::effective($request) === UserRole::Superadmin ? $query : $query->where('actor_role', '!=', 'superadmin');
    }
}
