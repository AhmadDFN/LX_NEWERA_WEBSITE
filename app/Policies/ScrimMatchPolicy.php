<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ScrimMatch;
use App\Models\User;
use App\Services\ScrimMatchMemberProjection;
use App\Support\RolePreview;

class ScrimMatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, UserRole::cases(), true);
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
        return $this->mayManage($user);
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

        return $requestUser?->is($user)
            ? RolePreview::effective($request)
            : $user->role;
    }
}
