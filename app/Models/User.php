<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $attributes = ['role' => 'user', 'is_active' => true];

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            $username = trim((string) $user->username);
            if (! preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $username)) {
                throw new \DomainException('Invalid username.');
            }
            $ownerName = strcasecmp($username, 'iRzell') === 0;
            if ($ownerName !== ($user->role === UserRole::Superadmin)) {
                throw new \DomainException('Only the reserved iRzell account may have the superadmin role.');
            }
            $user->username = $ownerName ? 'iRzell' : strtolower($username);
            if ($user->email !== null) {
                $user->email = strtolower(trim($user->email));
            }
        });
    }

    public function playerProfile(): HasOne
    {
        return $this->hasOne(PlayerProfile::class);
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email === null || $this->email_verified_at !== null;
    }

    public function mayAuthenticate(): bool
    {
        return $this->is_active && ($this->role !== UserRole::Superadmin || strcasecmp($this->username, 'iRzell') === 0)
            && (! Schema::hasTable('player_profiles') || ! $this->playerProfile()->where('status', 'inactive')->exists());
    }

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
