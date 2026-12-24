<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $fillable = ['division_id', 'name'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(DivisionPlacement::class);
    }

    public function scrimMatches(): HasMany
    {
        return $this->hasMany(ScrimMatch::class);
    }
}
