<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureFlag extends Model
{
    public const KEYS = ['roster_import', 'avatar_upload'];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['key', 'enabled'];

    public static function enabled(string $key): bool
    {
        return in_array($key, self::KEYS, true) && (bool) (self::find($key)?->enabled ?? true);
    }
}
