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
        [$query, $full, $tab, $filter, $filters] = $this->filtered($request);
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
            'logs' => $query->latest('id')->paginate(25)->appends($request->only('tab', 'actor', 'module', 'action'))->through(fn (ActivityLog $entry) => $this->summary($entry) + [
                'changes' => [
                    'before' => ['role' => $entry->changes['before']['role'] ?? null],
                    'after' => ['role' => $entry->changes['after']['role'] ?? null],
                ],
            ]),
            'full' => $full,
            'actors' => array_values($actors), 'tab' => $tab, 'actor' => $filter['actor'] ?? null, 'base' => '/'.$request->segment(1).'/logs', 'filters' => $filters,
        ]);
    }

    public function show(Request $request, int $log)
    {
        [$query] = $this->filtered($request);
        $entry = $query->findOrFail($log);

        return response()->json($this->summary($entry) + [
            'changes' => ['before' => $entry->changes['before'] ?? null, 'after' => $entry->changes['after'] ?? null],
        ])->header('Cache-Control', 'private, no-store');
    }

    private function summary(ActivityLog $entry): array
    {
        return $entry->only('id', 'actor_user_id', 'actor_role', 'module', 'action', 'summary', 'created_at') + [
            'actor_snapshot' => ['id' => $entry->actor_snapshot['id'], 'username' => $entry->actor_snapshot['username']],
        ];
    }

    private function filtered(Request $request): array
    {
        $full = RolePreview::effective($request) === UserRole::Superadmin;
        $filter = $request->validate(['tab' => ['nullable', 'in:all,superadmin,management'], 'actor' => ['required_if:tab,management', 'nullable', 'integer', 'min:1']]);
        $tab = $filter['tab'] ?? 'all';
        abort_if(! $full && $tab !== 'all', 403);
        $filters = $request->validate(['module' => ['nullable', 'string', 'max:64'], 'action' => ['nullable', 'string', 'max:80']]);
        $query = $this->visible($request);
        foreach (array_filter($filters, fn ($value) => $value !== null && $value !== '') as $field => $value) {
            $query->where($field, $value);
        }
        if ($tab === 'superadmin') {
            $query->where('actor_role', 'superadmin');
        } elseif ($tab === 'management') {
            $query->where('actor_role', 'management')->where('actor_snapshot->id', (int) $filter['actor']);
        }

        return [$query, $full, $tab, $filter, $filters];
    }

    private function visible(Request $request): Builder
    {
        $query = ActivityLog::query();

        return RolePreview::effective($request) === UserRole::Superadmin ? $query : $query->where('actor_role', '!=', 'superadmin');
    }
}
