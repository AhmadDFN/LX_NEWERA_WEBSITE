<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DivisionPlacement extends Model
{
    protected $fillable = ['player_profile_id', 'division_id', 'team_id', 'slot', 'squad_code'];

    protected static function booted(): void
    {
        static::saving(function (self $placement): void {
            if ($placement->squad_code !== null && ! Division::query()->whereKey($placement->division_id)->where('slug', 'warfare')->exists()) {
                throw new \DomainException('Squad codes are restricted to Warfare.');
            }
        });
    }

    public function playerProfile(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
