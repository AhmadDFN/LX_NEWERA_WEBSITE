<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

class PublicStaff
{
    public static function query(): Builder
    {
        $schema = Schema::hasColumns('player_profiles', ['official_staff_key', 'staff_division', 'staff_display_order', 'staff_is_leader']);

        return Schema::getConnection()->table('player_profiles as profiles')
            ->leftJoin('users', 'users.id', '=', 'profiles.user_id')
            ->where('profiles.status', 'active')
            ->where('profiles.publish_consent', true)
            ->where(function (Builder $query) use ($schema): void {
                $query->whereIn('users.role', ['superadmin', 'management']);
                if ($schema) {
                    $query->orWhereNotNull('profiles.official_staff_key');
                }
            })
            ->select(['profiles.id', 'profiles.ign', 'profiles.title', 'profiles.avatar_path'])
            ->when($schema, fn (Builder $query) => $query
                ->addSelect(['profiles.staff_division', 'profiles.staff_is_leader'])
                ->orderByRaw('profiles.staff_display_order IS NULL')
                ->orderBy('profiles.staff_display_order'))
            ->orderBy('profiles.ign');
    }
}
