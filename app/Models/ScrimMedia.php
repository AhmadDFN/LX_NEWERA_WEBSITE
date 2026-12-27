<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrimMedia extends Model
{
    protected $table = 'scrim_media';

    protected $attributes = ['visibility' => 'PRIVATE'];

    protected $hidden = ['path', 'vod_url'];

    protected $fillable = ['scrim_match_id', 'scrim_game_id', 'uploaded_by', 'kind', 'path', 'vod_url', 'bytes', 'width', 'height'];

    public function scopeMemberApproved(Builder $query): Builder
    {
        return $query->where('visibility', 'MEMBER_VISIBLE')->whereNotNull('approved_at');
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(ScrimMatch::class, 'scrim_match_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(ScrimGame::class, 'scrim_game_id');
    }
}
