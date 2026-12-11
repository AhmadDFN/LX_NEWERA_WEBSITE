<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    protected $fillable = ['slug', 'name'];

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(DivisionPlacement::class);
    }

    public function scrimMatches(): HasMany
    {
        return $this->hasMany(ScrimMatch::class);
    }

    public function scrimGames(): HasMany
    {
        return $this->hasMany(ScrimGame::class);
    }

    public function scrimMaps(): HasMany
    {
        return $this->hasMany(ScrimMap::class);
    }
}
