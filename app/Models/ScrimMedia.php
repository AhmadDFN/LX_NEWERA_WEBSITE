<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrimMedia extends Model
{
    protected $table = 'scrim_media';

    protected $hidden = ['path', 'vod_url'];

    protected $fillable = ['scrim_match_id', 'scrim_game_id', 'uploaded_by', 'kind', 'path', 'vod_url', 'bytes', 'width', 'height'];
}
