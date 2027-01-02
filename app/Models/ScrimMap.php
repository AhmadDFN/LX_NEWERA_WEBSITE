<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrimMap extends Model
{
    protected $fillable = ['division_id', 'slug', 'name', 'is_active', 'provenance'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActiveCatalog(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereHas('division', fn (Builder $division) => $division->whereIn('slug', ['warfare', 'detonation']));
    }

    public function photoUrl(): ?string
    {
        return $this->photo_id ? route('management.scrims.maps.photo', [$this->id, $this->photo_id], false) : null;
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
