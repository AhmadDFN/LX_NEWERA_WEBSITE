<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CalendarEvent extends Model
{
    public const CATEGORIES = ['scrim', 'internal', 'tournament', 'meeting'];

    public const STATUSES = ['tentative', 'confirmed', 'completed', 'cancelled'];

    public const TIMEZONE = 'Asia/Jakarta';

    protected $fillable = ['title', 'category', 'division_id', 'team_id', 'pic_user_id', 'opponent', 'format', 'starts_at', 'ends_at', 'status', 'notes', 'series_key', 'version', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'version' => 'integer'];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function scrimMatch(): HasOne
    {
        return $this->hasOne(ScrimMatch::class);
    }
}
