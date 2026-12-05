<?php

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Http\Request;

class RolePreview
{
    public static function current(Request $request): ?UserRole
    {
        $actor = $request->user();
        $value = $request->session()->get('view_as');
        $role = is_string($value) ? UserRole::tryFrom($value) : null;

        return $actor && $role && $role->level() < $actor->role->level() ? $role : null;
    }

    public static function effective(Request $request): ?UserRole
    {
        return self::current($request) ?? $request->user()?->role;
    }
}
