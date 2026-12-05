<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    protected $fillable = ['title', 'source_url', 'is_verified'];

    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }
}
