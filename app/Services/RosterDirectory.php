<?php

namespace App\Services;

use App\Models\DivisionPlacement;
use App\Models\PlayerProfile;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;

/** Reads the roster for management: directory cards, one team's lineup, and who can fill a slot. */
class RosterDirectory
{
    public const CATEGORIES = ['all', 'management', 'warfare', 'detonation', 'operation', 'casual', 'unplaced'];

    private const LIMIT = 30;

    /** @var array<int, true>|null */
    private ?array $members = null;

    /**
     * Keeps only known values, so an old or mistyped address still opens the directory.
     *
     * @return array{category: string, q: string, pathway: string, status: string, consent: string}
     */
    public static function filters(array $input): array
    {
        $pick = fn (string $key, array $allowed, string $default = '') => in_array($input[$key] ?? null, $allowed, true) ? $input[$key] : $default;

        return [
            'category' => $pick('category', self::CATEGORIES, 'all'),
            'q' => is_string($input['q'] ?? null) ? mb_substr(trim($input['q']), 0, 100) : '',
            'pathway' => $pick('pathway', RosterData::PATHWAYS),
            'status' => $pick('status', ['active', 'inactive']),
            'consent' => $pick('consent', ['yes', 'no']),
        ];
    }

    public function query(array $filters): Builder
    {
        return $this->filtered($filters)->tap(fn (Builder $query) => $this->category($query, $filters['category']))
            ->with($this->relations())->orderBy('ign')->orderBy('id');
    }

    /** @return array<string, int> */
    public function counts(array $filters): array
    {
        return collect(self::CATEGORIES)->mapWithKeys(fn (string $category) => [
            $category => $this->filtered($filters)->tap(fn (Builder $query) => $this->category($query, $category))->count(),
        ])->all();
    }

    /** @return array{total: int, players: list<array<string, mixed>>} */
    public function unplaced(): array
    {
        $query = PlayerProfile::unplaced();

        return [
            'total' => $query->count(),
            'players' => $this->rows((clone $query)->orderBy('ign')->limit(self::LIMIT)),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function lineup(Team $team): array
    {
        return $this->rows(PlayerProfile::whereHas('placements', fn ($q) => $q->where('team_id', $team->id))->orderBy('ign'));
    }

    /** @return list<array<string, mixed>> */
    public function candidates(Team $team, string $search): array
    {
        return $this->rows($this->search(PlayerProfile::rosterMembers(), $search)
            ->where('status', 'active')
            ->whereDoesntHave('placements', fn ($q) => $q->where('division_id', $team->division_id))
            ->withExists('placements')
            ->orderByRaw("CASE WHEN pathway = 'casual' THEN 1 ELSE 0 END")->orderBy('placements_exists')->orderBy('ign')
            ->limit(self::LIMIT));
    }

    /** @return array<string, mixed> */
    public function row(PlayerProfile $profile): array
    {
        $staff = ! $this->isMember($profile);

        return [
            'id' => $profile->id,
            'ign' => $profile->ign,
            'avatarUrl' => $profile->status === 'active' && $profile->publish_consent ? RosterAvatar::publicUrl($profile->avatar_path) : null,
            'pathway' => $profile->pathway,
            'status' => $profile->status,
            'staff' => $staff,
            'title' => $staff ? $profile->title : null,
            // Staff details are edited in the accounts module and stay there.
            'publish_consent' => $staff ? null : (bool) $profile->publish_consent,
            'uid' => $staff ? null : $profile->gameAccounts->first()?->account_uid,
            'province' => $staff ? null : $profile->province,
            'city' => $staff ? null : $profile->city,
            'primary_role' => $staff ? null : $profile->primary_role,
            'placements' => $profile->placements->map(fn (DivisionPlacement $placement) => [
                'division_id' => $placement->division_id,
                'division' => $placement->division?->slug,
                'team_id' => $placement->team_id,
                'team' => $placement->team?->name,
                'slot' => $placement->slot,
                'squad_code' => $placement->squad_code,
            ])->values()->all(),
        ];
    }

    private function rows(Builder $query): array
    {
        return $query->with($this->relations())->get()->map($this->row(...))->values()->all();
    }

    private function filtered(array $filters): Builder
    {
        return $this->search(PlayerProfile::query(), $filters['q'])
            ->when($filters['pathway'], fn ($q, $value) => $q->where('pathway', $value))
            ->when($filters['status'], fn ($q, $value) => $q->where('status', $value))
            ->when($filters['consent'], fn ($q, $value) => $q->where('publish_consent', $value === 'yes'));
    }

    private function search(Builder $query, string $term): Builder
    {
        return $query->when($term !== '', fn ($q) => $q->whereRaw("ign LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%']));
    }

    private function category(Builder $query, string $category): void
    {
        match ($category) {
            'all' => null,
            'management' => $query->whereNotIn('id', PlayerProfile::rosterMembers()->select('id')),
            'casual' => $query->where('pathway', 'casual'),
            'unplaced' => $query->unplaced(),
            default => $query->whereHas('placements.division', fn ($q) => $q->where('slug', $category)),
        };
    }

    private function isMember(PlayerProfile $profile): bool
    {
        $this->members ??= PlayerProfile::rosterMembers()->pluck('id')->mapWithKeys(fn ($id) => [$id => true])->all();

        return isset($this->members[$profile->id]);
    }

    private function relations(): array
    {
        return ['placements.team:id,name', 'placements.division:id,slug', 'gameAccounts' => fn ($q) => $q->where('game_slug', 'delta-force')];
    }
}
