<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlayerProfile extends Model
{
    protected $fillable = ['user_id', 'ign', 'title', 'avatar_path', 'status', 'pathway', 'publish_consent', 'province', 'city', 'primary_role', 'secondary_roles', 'is_vehicle_user', 'vehicle_specialties', 'is_ladies', 'official_staff_key', 'staff_division', 'staff_display_order', 'staff_is_leader'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['publish_consent' => 'boolean', 'staff_is_leader' => 'boolean', 'staff_display_order' => 'integer', 'is_vehicle_user' => 'boolean', 'is_ladies' => 'boolean', 'secondary_roles' => 'array', 'vehicle_specialties' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(DivisionPlacement::class);
    }

    public function gameAccounts(): HasMany
    {
        return $this->hasMany(PlayerGameAccount::class);
    }

    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(function () use ($options) {
            $sync = ! $this->exists || $this->isDirty(['user_id', 'status']);
            $saved = parent::save($options);
            if ($saved && $sync && $this->user_id !== null) {
                $this->user()->update(['is_active' => $this->status === 'active']);
            }

            return $saved;
        });
    }
}
