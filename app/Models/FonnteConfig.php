<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class FonnteConfig extends Model
{
    public $timestamps = false;

    protected $table = 'fonnte_configs';

    protected $fillable = ['key', 'value', 'description'];

    public function getDecryptedValue(string $key): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null ? null : Crypt::decryptString($value);
    }

    public function getPlainValue(string $key): ?string
    {
        return static::query()->where('key', $key)->value('value');
    }

    public function setEncrypted(string $key, string $value, ?string $description = null): static
    {
        return static::query()->updateOrCreate(['key' => $key], [
            'value' => Crypt::encryptString($value),
            'description' => $description,
        ]);
    }
}
