<?php

namespace App\Models;

use App\Services\ScrimTiming;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScrimMatch extends Model
{
    public const STATUSES = ['BOOKING', 'BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED', 'LIVE', 'COMPLETED', 'CANCELLED', 'DECLINED'];

    public const MEMBER_VISIBLE_STATUSES = ['CONFIRMED', 'LIVE', 'COMPLETED'];

    protected $fillable = ['calendar_event_id', 'division_id', 'team_id', 'status', 'version', 'opponent', 'open_room_at', 'scheduled_ends_at', 'series_kind', 'series_count', 'negotiation_notes'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'series_count' => 'integer',
            'negotiation_notes' => 'encrypted',
            'open_room_at' => 'immutable_datetime',
            'start_game_override_at' => 'immutable_datetime',
            'scheduled_ends_at' => 'immutable_datetime',
        ];
    }

    protected function startGameAt(): Attribute
    {
        return Attribute::get(fn () => ScrimTiming::start($this));
    }

    /** Adds `finalized`: whether the revision this match currently shows is final. */
    public function scopeWithFinalized(Builder $query): Builder
    {
        if (! Schema::hasColumn('scrim_result_revisions', 'finalized_at')) {
            return $query;
        }

        return $query->addSelect(['finalized' => self::latestFinality()])->withCasts(['finalized' => 'boolean']);
    }

    public function scopeNotFinalized(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where(self::latestFinality(), '=', 0)
            ->orWhereNotExists(self::latestRevision()));
    }

    /** Same conditions as ScrimMatchMemberProjection::from. */
    public function scopeMemberVisible(Builder $query): Builder
    {
        return $query->whereIn('scrim_matches.status', self::MEMBER_VISIBLE_STATUSES)->whereHas('division')
            ->whereHas('calendarEvent', fn (Builder $event) => $event->where('category', 'scrim')
                ->whereColumn('calendar_events.division_id', 'scrim_matches.division_id')
                ->where(fn (Builder $team) => $team->whereColumn('calendar_events.team_id', 'scrim_matches.team_id')
                    ->orWhere(fn (Builder $none) => $none->whereNull('calendar_events.team_id')->whereNull('scrim_matches.team_id'))));
    }

    /** Adds `result_games`: the games of the latest finalized revision, as JSON. */
    public function scopeWithFinalGames(Builder $query): Builder
    {
        return $query->addSelect(['result_games' => self::latestRevision()->select('games')->whereNotNull('finalized_at')]);
    }

    private static function latestFinality(): QueryBuilder
    {
        return self::latestRevision()->selectRaw('CASE WHEN finalized_at IS NULL THEN 0 ELSE 1 END');
    }

    /** Same revision ceiling as ScrimResults::read. */
    private static function latestRevision(): QueryBuilder
    {
        return DB::table('scrim_result_revisions')
            ->whereColumn('scrim_match_id', 'scrim_matches.id')
            ->whereColumn('version', '<=', 'scrim_matches.version')
            ->orderByDesc('version')->limit(1);
    }

    public function calendarEvent(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function games(): HasMany
    {
        return $this->hasMany(ScrimGame::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ScrimContact::class);
    }
}
