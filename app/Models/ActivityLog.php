<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_user_id', 'actor_snapshot', 'actor_role', 'module', 'action', 'subject_type', 'subject_id', 'summary', 'changes', 'ip_address'];

    protected function casts(): array
    {
        return ['actor_snapshot' => 'array', 'changes' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    protected static function booted(): void
    {
        $immutable = static fn () => throw new \LogicException('Activity logs are append-only.');
        static::updating($immutable);
        static::deleting($immutable);
    }
}
