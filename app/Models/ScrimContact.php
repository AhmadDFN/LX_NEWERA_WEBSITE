<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrimContact extends Model
{
    protected $fillable = ['scrim_match_id', 'division_id', 'position', 'channel', 'label', 'value'];

    /** Management-private: the raw value is encrypted at rest and hidden from JSON. */
    protected $hidden = ['value'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'value' => 'encrypted',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(ScrimMatch::class, 'scrim_match_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
