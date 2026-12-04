<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $settings = Schema::hasTable('site_settings')
            && Schema::hasColumn('site_settings', 'recruitment_open')
            ? Schema::getConnection()->table('site_settings')->first()
            : null;
        $recruitmentUrl = Schema::hasTable('site_settings')
            && Schema::hasColumn('site_settings', 'recruitment_url')
            ? ($settings->recruitment_url ?? null)
            : null;
        $recruitmentOpen = (bool) ($settings->recruitment_open ?? false) && filled($recruitmentUrl);

        $rosterPreview = [];

        if (Schema::hasTable('player_profiles')
            && Schema::hasColumn('player_profiles', 'publish_consent')
            && Schema::hasColumn('player_profiles', 'ign')
            && Schema::hasColumn('player_profiles', 'avatar_path')
            && Schema::hasColumn('player_profiles', 'id')
            && Schema::hasColumn('player_profiles', 'status')) {
            $rosterPreview = Schema::getConnection()
                ->table('player_profiles')
                ->where('status', 'active')
                ->where('publish_consent', true)
                ->select('id', 'ign', 'avatar_path')
                ->limit(4)
                ->get()
                ->map(fn (object $profile): array => [
                    'ign' => $profile->ign,
                    'avatarUrl' => $profile->avatar_path ? asset(preg_replace('/\.png$/i', '.webp', $profile->avatar_path)) : null,
                ])
                ->all();
        }

        return Inertia::render('Home', [
            'recruitmentOpen' => $recruitmentOpen,
            'recruitmentUrl' => $recruitmentUrl,
            'rosterPreview' => $rosterPreview,
            'legacy' => [['title' => 'TBX → Luxury Elite', 'body' => 'Luxury Elite adalah nama baru dari komunitas TBX FAMS.']],
            'achievements' => $this->publicRows('achievements', ['title', 'source_url'], 'is_verified', ['source_url' => 'source']),
            'upcomingEvents' => $this->publicRows('events', ['title', 'starts_at'], 'is_active', ['starts_at' => 'date']),
            'sponsors' => $this->publicRows('sponsors', ['name', 'logo_path'], 'is_active', ['logo_path' => 'logoUrl']),
        ]);
    }

    /** @param list<string> $columns
     * @return list<array<string, mixed>>
     */
    private function publicRows(string $table, array $columns, string $activeColumn, array $aliases = []): array
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $activeColumn)) {
            return [];
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return [];
            }
        }

        return Schema::getConnection()
            ->table($table)
            ->where($activeColumn, true)
            ->select($columns)
            ->get()
            ->map(function (object $row) use ($aliases): array {
                $values = (array) $row;
                foreach ($aliases as $source => $target) {
                    $values[$target] = $target === 'logoUrl' && $values[$source]
                        ? asset($values[$source])
                        : $values[$source];
                    unset($values[$source]);
                }

                return $values;
            })
            ->all();
    }
}
