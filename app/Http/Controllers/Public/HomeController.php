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

        $achievements = $this->publicRows('achievements', ['title', 'source_url'], 'is_verified', ['source_url' => 'source']);
        if ($achievements === [] && (! Schema::hasTable('achievements') || ! Schema::getConnection()->table('achievements')->exists())) {
            $achievements = [
                ['title' => 'Peserta Group D — DFNC Season 2: Mobile Warfare (2026)', 'source' => 'https://liquipedia.net/deltaforce/Delta_Force_National_Championship/2026/Season_2/Mobile/Warfare/Group_Stage'],
                ['title' => 'Juara 1 — Tournament Squad Merdeka with 5 KAGE (Squad SSS • Era TBX, 17 Agu 2025)', 'source' => 'https://tbxfams.my.id/'],
                ['title' => 'Championship Victory — Turnamen Nasional Delta Force (TBX Fams • Era TBX, 27 Agu 2025)', 'source' => 'https://tbxfams.my.id/'],
                ['title' => 'Runner-Up — Tournament Zoids (Squad SSS • Era TBX, 2 Jul 2025)', 'source' => 'https://tbxfams.my.id/'],
            ];
        }

        return Inertia::render('Home', [
            'recruitmentOpen' => $recruitmentOpen,
            'recruitmentUrl' => $recruitmentUrl,
            'rosterPreview' => $rosterPreview,
            'management' => [
                'leader' => [
                    'nick' => 'IronFist`LX',
                    'role' => 'Leader',
                    'div' => 'COMMAND',
                    'avatarUrl' => asset('images/Pengurus/Iron Fist.webp'),
                ],
                'members' => [
                    ['nick' => 'Ravenix`LX', 'role' => 'Social Media', 'div' => 'DIV SOCMED', 'avatarUrl' => asset('images/Pengurus/Ravenix.webp')],
                    ['nick' => 'Lylith`LX', 'role' => 'Social Media', 'div' => 'DIV SOCMED', 'avatarUrl' => asset('images/Pengurus/Lylith.webp')],
                    ['nick' => 'Cha`LX', 'role' => 'Social Media', 'div' => 'DIV SOCMED', 'avatarUrl' => asset('images/Pengurus/Cha.webp')],
                    ['nick' => 'Rimuru`LX', 'role' => 'Recruitment', 'div' => 'DIV RECRUITMENT', 'avatarUrl' => asset('images/Pengurus/Rimuru.webp')],
                    ['nick' => 'Xua`LX', 'role' => 'Recruitment', 'div' => 'DIV RECRUITMENT', 'avatarUrl' => asset('images/Pengurus/Xua.webp')],
                    ['nick' => 'iRzell`LX', 'role' => 'Public Relation', 'div' => 'DIV PUBLIC RELATION', 'avatarUrl' => asset('images/Pengurus/iRzell.webp')],
                    ['nick' => 'Tuff`LX', 'role' => 'Public Relation', 'div' => 'DIV PUBLIC RELATION', 'avatarUrl' => asset('images/Pengurus/Tuff.webp')],
                    ['nick' => 'Kesi`LX', 'role' => 'Ladies Management', 'div' => 'DIV LADIES', 'avatarUrl' => asset('images/Pengurus/Kesi.webp')],
                    ['nick' => 'ASBAK`LX', 'role' => 'Operation Management', 'div' => 'DIV OPERATION', 'avatarUrl' => asset('images/Pengurus/Asbak.webp')],
                    ['nick' => 'Asa`LX', 'role' => 'Penasihat', 'div' => 'ADVISORY', 'avatarUrl' => asset('images/Pengurus/Asa.webp')],
                ],
            ],
            'legacy' => [
                ['phase' => 'Era TBX', 'title' => 'TBX Fams', 'body' => 'Awal mula perjalanan komunitas. TBX membangun fondasi persaudaraan dan budaya kompetitif di Delta Force.'],
                ['phase' => 'Transformasi', 'title' => 'Luxury Elite (LX)', 'body' => 'Evolusi identitas. TBX bertransformasi menjadi Luxury Elite, membawa standar baru: Precision is Our Luxury.'],
                ['phase' => 'Saat Ini', 'title' => 'REFORM • New Era', 'body' => 'Luxury Elite memasuki era baru dengan struktur 9 divisi aktif dan kemitraan bersama Elite E-Sport di Delta Force Mobile. With Luxury Elite, We Rise.'],
            ],
            'achievements' => $achievements,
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
