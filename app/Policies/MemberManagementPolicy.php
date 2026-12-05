<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class MemberManagementPolicy
{
    public function permits(User $actor, UserRole $effective, UserRole $target): bool
    {
        return $actor->role->level() >= $effective->level() && $effective->level() > $target->level();
    }
}
