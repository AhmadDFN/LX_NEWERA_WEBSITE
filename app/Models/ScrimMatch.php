<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrimMatch extends Model
{
    public const STATUSES = ['BID', 'NEGOTIABLE', 'PENDING', 'CONFIRMED', 'LIVE', 'COMPLETED', 'CANCELLED', 'DECLINED'];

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
        return Attribute::get(fn () => $this->start_game_override_at ?? $this->open_room_at?->addMinutes(15));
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
