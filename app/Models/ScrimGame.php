<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrimGame extends Model
{
    protected $fillable = ['scrim_match_id', 'division_id', 'scrim_map_id', 'game_number', 'side', 'status', 'version'];

    protected function casts(): array
    {
        return ['game_number' => 'integer', 'version' => 'integer'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(ScrimMatch::class, 'scrim_match_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(ScrimMap::class, 'scrim_map_id');
    }
}
