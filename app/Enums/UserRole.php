<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Management = 'management';
    case User = 'user';

    public function level(): int
    {
        return match ($this) {
            self::Superadmin => 3, self::Management => 2, self::User => 1
        };
    }
}
