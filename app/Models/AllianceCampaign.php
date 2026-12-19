<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllianceCampaign extends Model
{
    protected $fillable = [
        'sponsor_id', 'title', 'media_kind', 'source_url', 'post_id', 'media_path',
        'placement', 'priority', 'publish_state', 'starts_at', 'ends_at', 'version',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'version' => 'integer', 'priority' => 'integer'];
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }
}
