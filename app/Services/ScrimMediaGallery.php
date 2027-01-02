<?php

namespace App\Services;

use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/** Reads media across matches. Managers see all non-cancelled matches; members see what each match already lists for them. */
class ScrimMediaGallery
{
    private const PER_PAGE = 24;

    private const MATCHES = 20;

    private const STATES = ['review' => 'PRIVATE', 'visible' => 'MEMBER_VISIBLE', 'archived' => 'ARCHIVED'];

    public static function ready(): bool
    {
        return Schema::hasTable('scrim_media') && Schema::hasColumns('scrim_media', ['visibility', 'approved_at']);
    }

    /** @param  array{division?: ?string, kind?: ?string, state?: ?string, match?: ?int}  $filters */
    public function paginate(array $filters, bool $manager): LengthAwarePaginator
    {
        $items = $this->visible($manager)
            ->when($filters['division'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('match.division', fn (Builder $d) => $d->where('slug', $slug)))
            ->when($filters['kind'] ?? null, fn (Builder $q, string $kind) => $q->where('kind', $kind))
            ->when($filters['match'] ?? null, fn (Builder $q, int $match) => $q->where('scrim_match_id', $match))
            ->when($manager, fn (Builder $q) => isset($filters['state'])
                ? $q->where('visibility', self::STATES[$filters['state']])
                : $q->where('visibility', '!=', 'ARCHIVED'))
            ->with(['match.division:id,slug', 'match.calendarEvent:id,starts_at', 'game:id,game_number'])
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();
        $results = $this->results($items->getCollection()->pluck('match')->unique('id'));

        return $items->through(fn (ScrimMedia $item) => [
            'id' => $item->id,
            'match_id' => $item->scrim_match_id,
            'kind' => $item->kind,
            'division' => $item->match->division?->slug,
            'opponent' => $item->match->opponent,
            'date' => $item->match->calendarEvent?->starts_at?->utc()->toISOString(),
            'game_number' => $item->game?->game_number,
            'result' => $results[$item->scrim_match_id] ?? null,
            'visibility' => $manager ? $item->visibility : null,
            'vod_url' => $item->vod_url,
        ] + self::urls($item, ! $manager));
    }

    /** @return array{id: int, opponent: ?string}|null */
    public function match(int $id, bool $manager): ?array
    {
        return ScrimMatch::query()->when(! $manager, fn (Builder $q) => $q->memberVisible())->find($id)?->only('id', 'opponent');
    }

    /** Matches that still accept media. */
    public function matches(string $search): Collection
    {
        return ScrimMatch::whereNotIn('status', ScrimMediaVault::CLOSED)
            ->when($search !== '', fn (Builder $q) => $q->whereRaw("LOWER(opponent) LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%']))
            ->with(['division:id,slug', 'team:id,name', 'calendarEvent:id,starts_at'])
            ->latest('id')->limit(self::MATCHES)->get()
            ->map(fn (ScrimMatch $match) => [
                'id' => $match->id,
                'opponent' => $match->opponent,
                'division' => $match->division?->slug,
                'team' => $match->team?->name,
                'date' => $match->calendarEvent?->starts_at?->utc()->toISOString(),
            ]);
    }

    public function reviewCount(?string $division): int
    {
        return ! self::ready() ? 0 : $this->visible(true)->where('visibility', 'PRIVATE')
            ->when($division, fn (Builder $q) => $q->whereHas('match.division', fn (Builder $d) => $d->where('slug', $division)))->count();
    }

    /**
     * @param  list<int>  $matches
     * @return array<int, int>
     */
    public function counts(array $matches, bool $manager): array
    {
        return ! self::ready() ? [] : $this->visible($manager)->whereIn('scrim_match_id', $matches)
            ->when($manager, fn (Builder $q) => $q->where('visibility', '!=', 'ARCHIVED'))
            ->groupBy('scrim_match_id')->selectRaw('scrim_match_id, COUNT(*) AS total')->pluck('total', 'scrim_match_id')->all();
    }

    /** @return array{preview_url: ?string, download_url: ?string} */
    public static function urls(ScrimMedia $item, bool $member): array
    {
        $url = fn (string $name) => $item->path ? route($name, [$item->scrim_match_id, $item->id], false) : null;

        return [
            'preview_url' => $url($member ? 'scrim.media.member-preview' : 'scrim.media.preview'),
            'download_url' => $url($member ? 'scrim.media.attachment' : 'scrim.media.download'),
        ];
    }

    private function visible(bool $manager): Builder
    {
        return ScrimMedia::query()->whereHas('match', fn (Builder $m) => $m->where('status', '!=', 'CANCELLED'))->when(! $manager, fn (Builder $q) => $q->memberApproved()->whereHas('match', fn (Builder $m) => $m->memberVisible()));
    }

    /** @return array<int, array<string, mixed>> */
    private function results(Collection $matches): array
    {
        return ScrimMatch::whereKey($matches->pluck('id'))->memberVisible()->where('status', 'COMPLETED')
            ->whereHas('calendarEvent', fn (Builder $event) => $event->where('status', 'completed'))
            ->select('id', 'division_id', 'series_count')->withFinalGames()->with('division:id,slug')->get()
            ->mapWithKeys(fn (ScrimMatch $match) => [
                $match->id => ScrimOutcome::from(json_decode($match->result_games ?? '[]', true), $match->division->slug, (int) $match->series_count),
            ])->filter()->map(ScrimOutcome::summary(...))->all();
    }
}
