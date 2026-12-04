<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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

        if ($this->hasRosterSchema()) {
            $members = $this->publicMembers();
            if (Schema::hasTable('users')
                && Schema::hasColumn('player_profiles', 'user_id')
                && Schema::hasColumn('player_profiles', 'title')
                && Schema::hasColumn('users', 'role')) {
                $management = $this->managementMembers();
                $membersByCategory['management'] = $management;
                foreach ($management as $manager) {
                    if (isset($members[$manager['id']])) {
                        $members[$manager['id']]['title'] = $manager['title'];
                    }
                }
            }
            $membersByCategory['all'] = array_map(fn (array $member): array => $this->publicShape($member), $members);

            foreach (['warfare', 'detonation', 'operation', 'casual'] as $division) {
                $membersByCategory[$division] = array_map(
                    fn (array $member): array => $this->publicShape($member),
                    array_values(array_filter($members, fn (array $member): bool => in_array($division, $member['divisions'] ?? [], true))),
                );
            }
        }

        return Inertia::render('Roster/Index', [
            'categories' => self::CATEGORIES,
            'membersByCategory' => $membersByCategory,
        ]);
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
            ->get();

        $members = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $members[$id] ??= [
                'id' => $id,
                'ign' => $row->ign,
                'avatarUrl' => $row->avatar_path ? asset(preg_replace('/\.png$/i', '.webp', $row->avatar_path)) : null,
                'divisions' => [],
            ];
            if ($row->slug && in_array($row->slug, ['warfare', 'detonation', 'operation', 'casual'], true)) {
                $members[$id]['divisions'][] = $row->slug;
            }
        }

        return array_values($members);
    }

    /** @return list<array{id: int, ign: string, avatarUrl: ?string, title: string}> */
    private function managementMembers(): array
    {
        return Schema::getConnection()->table('player_profiles')
            ->join('users', 'users.id', '=', 'player_profiles.user_id')
            ->where('player_profiles.status', 'active')
            ->where('player_profiles.publish_consent', true)
            ->whereIn('users.role', ['superadmin', 'manager', 'coach'])
            ->select('player_profiles.id', 'player_profiles.ign', 'player_profiles.avatar_path', 'player_profiles.title')
            ->get()
            ->map(fn (object $profile): array => [
                'id' => (int) $profile->id,
                'ign' => $profile->ign,
                'avatarUrl' => $profile->avatar_path ? asset(preg_replace('/\.png$/i', '.webp', $profile->avatar_path)) : null,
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
