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

    protected $fillable = ['calendar_event_id', 'division_id', 'team_id', 'status', 'version', 'opponent', 'open_room_at', 'scheduled_ends_at'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'open_room_at' => 'immutable_datetime',
            'scheduled_ends_at' => 'immutable_datetime',
        ];
    }

    protected function startGameAt(): Attribute
    {
        return Attribute::get(fn () => $this->open_room_at?->addMinutes(15));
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
}
