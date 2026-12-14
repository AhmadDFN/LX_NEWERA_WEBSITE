<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\AllianceCampaigns;
use App\Services\PublicStaff;
use App\Services\RosterAvatar;
use App\Services\SponsorLogo;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(AllianceCampaigns $allianceCampaigns): Response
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
                    'avatarUrl' => RosterAvatar::publicUrl($profile->avatar_path),
                ])
                ->all();
        }

        $achievements = $this->publicRows('achievements', ['title', 'source_url'], 'is_verified', ['source_url' => 'source']);

        return Inertia::render('Home', [
            'recruitmentOpen' => $recruitmentOpen,
            'recruitmentUrl' => $recruitmentUrl,
            'rosterPreview' => $rosterPreview,
            'management' => $this->publicManagement(),
            'legacy' => $this->publicRows('legacy_entries', ['id', 'phase', 'title', 'body'], 'is_verified', order: 'display_order'),
            'achievements' => $achievements,
            'upcomingEvents' => $this->publicRows('events', ['title', 'starts_at'], 'is_active', ['starts_at' => 'date']),
            'sponsors' => $this->publicRows('sponsors', (Schema::hasColumn('sponsors', 'description') ? ['name', 'logo_path', 'description'] : ['name', 'logo_path']), 'is_active', ['logo_path' => 'logoUrl']),
            'allianceCampaign' => $allianceCampaigns->publicSelection(),
        ]);
    }

    private function publicManagement(): array
    {
        $result = ['leader' => null, 'members' => []];
        if (! Schema::hasTable('player_profiles') || ! Schema::hasColumns('player_profiles', ['user_id', 'ign', 'title', 'avatar_path', 'status', 'publish_consent']) || ! Schema::hasColumn('users', 'role')) {
            return $result;
        }
        foreach (PublicStaff::query()->get() as $row) {
            $entry = ['nick' => $row->ign, 'role' => $row->title ?? 'Pengurus', 'div' => $row->staff_division ?? 'PENGURUS', 'avatarUrl' => RosterAvatar::publicUrl($row->avatar_path)];
            if (($row->staff_is_leader ?? false) && $result['leader'] === null) {
                $result['leader'] = $entry;
            } else {
                $result['members'][] = $entry;
            }
        }

        return $result;
    }

    /** @param list<string> $columns
     * @return list<array<string, mixed>>
     */
    private function publicRows(string $table, array $columns, string $activeColumn, array $aliases = [], ?string $order = null): array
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
            ->when($order !== null && Schema::hasColumn($table, (string) $order), fn ($query) => $query->orderBy($order)->orderBy('id'))
            ->get()
            ->map(function (object $row) use ($aliases): array {
                $values = (array) $row;
                foreach ($aliases as $source => $target) {
                    $values[$target] = $target === 'logoUrl'
                        ? SponsorLogo::url($values[$source])
                        : $values[$source];
                    unset($values[$source]);
                }

                return $values;
            })
            ->all();
    }
}
