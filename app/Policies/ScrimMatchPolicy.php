<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\ScrimMatch;
use App\Models\User;
use App\Services\ScrimMatchMemberProjection;
use App\Support\RolePreview;

class ScrimMatchPolicy
{
    public function viewAny(User $user): bool
    {
        $effectiveRole = $this->effectiveRole($user);

        return $user->is_active && $effectiveRole !== null && in_array($effectiveRole, UserRole::cases(), true);
    }

    public function view(User $user, ScrimMatch $scrimMatch): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($this->mayManage($user)) {
            return true;
        }

        return $this->effectiveRole($user) === UserRole::User
            && ScrimMatchMemberProjection::from($scrimMatch) !== null;
    }

    public function create(User $user): bool
    {
        return $this->mayManage($user);
    }

    public function update(User $user, ScrimMatch $scrimMatch): bool
    {
        return $this->mayManage($user);
    }

    public function delete(User $user, ScrimMatch $scrimMatch): bool
    {
        // History deletion has no approved use case; preserve all Scrim records.
        return false;
    }

    private function mayManage(User $user): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Management, UserRole::Superadmin], true)
            && in_array($this->effectiveRole($user), [UserRole::Management, UserRole::Superadmin], true);
    }

    private function effectiveRole(User $user): ?UserRole
    {
        $request = request();
        $requestUser = $request->user();

        if (! $request->hasSession()
            || ! $requestUser?->is($user)
            || ! EnsurePrivilegedAuthentication::permits($user, $request)) {
            return null;
        }

        return RolePreview::effective($request);
    }
}
