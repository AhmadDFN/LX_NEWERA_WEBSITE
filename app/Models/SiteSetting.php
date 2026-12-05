<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['recruitment_open', 'recruitment_url'];

    protected function casts(): array
    {
        return ['recruitment_open' => 'boolean'];
    }
}
