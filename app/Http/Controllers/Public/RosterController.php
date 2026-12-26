<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\GovernanceRules;
use App\Services\PublicStaff;
use App\Services\RosterAvatar;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class RosterController extends Controller
{
    private const CATEGORIES = [
        ['key' => 'management', 'label' => 'Management'],
        ['key' => 'warfare', 'label' => 'Warfare'],
        ['key' => 'detonation', 'label' => 'Detonation'],
        ['key' => 'operation', 'label' => 'Operation'],
        ['key' => 'casual', 'label' => 'Casual'],
        ['key' => 'all', 'label' => 'All Members'],
    ];

    public function __invoke(): Response
    {
        $membersByCategory = array_fill_keys(array_column(self::CATEGORIES, 'key'), []);

        $teamQuotas = [];
        if ($this->hasRosterSchema()) {
            $teamQuotas = $this->teamQuotas();
            $members = $this->publicMembers();
            if (Schema::hasTable('users')
                && Schema::hasColumn('player_profiles', 'user_id')
                && Schema::hasColumn('player_profiles', 'title')
                && Schema::hasColumns('users', ['id', 'role'])) {
                $management = $this->managementMembers();
                $membersByCategory['management'] = $management;
            }
            $membersByCategory['all'] = array_map(fn (array $member): array => $this->publicShape($member), $members);

            foreach (['warfare', 'detonation', 'operation', 'casual'] as $division) {
                $membersByCategory[$division] = array_map(
                    fn (array $member): array => $this->publicShape($member),
                    array_values(array_filter($members, fn (array $member): bool => in_array($division, $member['divisions'] ?? [], true))),
                );
            }
        }

        return Inertia::render(auth()->check() ? 'Roster/Workspace' : 'Roster/Index', [
            'categories' => self::CATEGORIES,
            'teamQuotas' => $teamQuotas,
            'capacities' => collect(['warfare', 'detonation', 'operation'])
                ->mapWithKeys(fn ($slug) => [$slug => GovernanceRules::quota($slug)]),
            'membersByCategory' => $membersByCategory,
        ]);
    }

    private function teamQuotas(): array
    {
        if (! Schema::hasColumns('teams', ['id', 'name', 'division_id'])
            || ! Schema::hasColumns('division_placements', ['team_id', 'slot', 'squad_code'])) {
            return [];
        }

        $db = Schema::getConnection();
        $placements = $db->table('division_placements as p')
            ->join('player_profiles as profiles', 'profiles.id', '=', 'p.player_profile_id')
            ->where('profiles.status', 'active')
            ->where('profiles.publish_consent', true)
            ->select('p.team_id', 'p.division_id', 'p.slot', 'p.squad_code');

        return $db->table('teams')
            ->join('divisions', 'divisions.id', '=', 'teams.division_id')
            ->leftJoinSub($placements, 'visible', fn ($join) => $join
                ->on('visible.team_id', '=', 'teams.id')->on('visible.division_id', '=', 'teams.division_id'))
            ->whereIn('divisions.slug', ['warfare', 'detonation', 'operation'])
            ->orderBy('teams.id')
            ->get(['teams.id', 'teams.name', 'divisions.slug', 'visible.slot', 'visible.squad_code'])
            ->groupBy('id')->map(function ($rows) {
                $team = $rows->first();

                return [
                    'id' => (int) $team->id,
                    'name' => $team->name,
                    'division' => $team->slug,
                    'starters' => $rows->where('slot', 'starter')->count(),
                    'substitutes' => $rows->where('slot', 'substitute')->count(),
                    'squads' => $team->slug === 'warfare'
                        ? $rows->pluck('squad_code')->filter(fn ($code) => filled($code))->uniqueStrict()->sort()->values()->all()
                        : [],
                ];
            })->values()->all();
    }

    private function hasRosterSchema(): bool
    {
        return Schema::hasTable('player_profiles')
            && Schema::hasTable('division_placements')
            && Schema::hasTable('divisions')
            && Schema::hasColumn('player_profiles', 'id')
            && Schema::hasColumn('player_profiles', 'ign')
            && Schema::hasColumn('player_profiles', 'avatar_path')
            && Schema::hasColumn('player_profiles', 'publish_consent')
            && Schema::hasColumn('player_profiles', 'status')
            && Schema::hasColumn('division_placements', 'player_profile_id')
            && Schema::hasColumn('division_placements', 'division_id')
            && Schema::hasColumn('divisions', 'id')
            && Schema::hasColumn('divisions', 'slug');
    }

    /** @return list<array{id: int, ign: string, avatarUrl: ?string, title?: string, isManagement: bool, divisions: list<string>}> */
    private function publicMembers(): array
    {
        $rows = Schema::getConnection()
            ->table('player_profiles as profiles')
            ->leftJoin('division_placements as placements', 'profiles.id', '=', 'placements.player_profile_id')
            ->leftJoin('divisions', 'divisions.id', '=', 'placements.division_id')
            ->where('profiles.status', 'active')
            ->where('profiles.publish_consent', true)
            ->select('profiles.id', 'profiles.ign', 'profiles.avatar_path', 'divisions.slug')
            ->addSelect(Schema::hasColumn('player_profiles', 'pathway') ? 'profiles.pathway' : Schema::getConnection()->raw('NULL as pathway'))
            ->get();

        $members = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $members[$id] ??= [
                'id' => $id,
                'ign' => $row->ign,
                'avatarUrl' => RosterAvatar::publicUrl($row->avatar_path),
                'divisions' => $row->pathway === 'casual' ? ['casual'] : [],
            ];
            if ($row->slug && in_array($row->slug, ['warfare', 'detonation', 'operation'], true)) {
                $members[$id]['divisions'][] = $row->slug;
            }
        }

        return array_values($members);
    }

    /** @return list<array{id: int, ign: string, avatarUrl: ?string, title: string}> */
    private function managementMembers(): array
    {
        return PublicStaff::query()->get()
            ->map(fn (object $profile): array => [
                'id' => (int) $profile->id,
                'ign' => $profile->ign,
                'avatarUrl' => RosterAvatar::publicUrl($profile->avatar_path),
                'title' => $profile->title,
            ])
            ->all();
    }

    /** @param array<string, mixed> $member
     * @return array{id: int, ign: string, avatarUrl: ?string}
     */
    private function publicShape(array $member): array
    {
        return ['id' => $member['id'], 'ign' => $member['ign'], 'avatarUrl' => $member['avatarUrl']];
    }
}
