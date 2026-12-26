<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class GovernanceRules
{
    public const DEFAULTS = [
        'warfare' => ['starter' => 20, 'substitute' => 5],
        'detonation' => ['starter' => 5, 'substitute' => 2],
        'operation' => ['starter' => 3, 'substitute' => 2],
        'interval' => 15,
        'deadline' => 'open_room',
    ];

    public static function current(): array
    {
        $row = Schema::hasTable('governance_versions')
            ? DB::table('governance_versions')->orderByDesc('version')->first() : null;

        return [
            'ready' => $row !== null,
            'version' => (int) ($row->version ?? 0),
            'rules' => $row ? json_decode($row->rules, true, flags: JSON_THROW_ON_ERROR) : self::DEFAULTS,
        ];
    }

    public static function quota(string $division): array
    {
        $quota = self::current()['rules'][strtolower($division)] ?? null;

        return is_array($quota) ? $quota : ['starter' => 0, 'substitute' => 0];
    }

    public static function interval(): int
    {
        return self::current()['rules']['interval'];
    }

    public static function deadline(): string
    {
        return self::current()['rules']['deadline'];
    }
}
