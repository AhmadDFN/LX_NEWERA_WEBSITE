<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Owner-approved map pools: Warfare from docs/fixtures/scrim-v2-warfare-maps.json
     * (9 Dec 2026); Detonation and Operations approved on 31 Dec 2026 from
     * https://bloxodes.com/wiki/delta-force/maps (22 Nov 2026). Only missing rows
     * are inserted so labels, deactivation calls, and game history stay intact.
     */
    public function up(): void
    {
        $pools = [
            'warfare' => [
                'provenance' => 'owner-confirmed',
                'maps' => [
                    'ascension' => 'Ascension',
                    'cracked' => 'Cracked',
                    'threshold' => 'Threshold',
                    'trench-lines' => 'Trench Lines',
                    'trainwreck' => 'Trainwreck',
                    'cyclone' => 'Cyclone',
                    'fault' => 'Fault',
                    'aftershock' => 'Aftershock',
                    'zenith-port' => 'Zenith Port',
                    'the-mog' => 'The Mog',
                    'coliseum' => 'Coliseum',
                    'monument' => 'Monument',
                    'knife-edge' => 'Knife Edge',
                    'shafted' => 'Shafted',
                ],
            ],
            'detonation' => [
                'provenance' => 'owner-approved:bloxodes-2026-11-22',
                'maps' => [
                    'power-station' => 'Power Station',
                    'shariq-manor' => 'Shariq Manor',
                    'transit' => 'Transit',
                ],
            ],
            'operation' => [
                'provenance' => 'owner-approved:bloxodes-2026-11-22',
                'maps' => [
                    'zero-dam' => 'Zero Dam',
                    'layali-grove' => 'Layali Grove',
                    'space-city' => 'Space City',
                    'brakkesh' => 'Brakkesh',
                    'tide-prison' => 'Tide Prison',
                    'az3' => 'AZ3',
                ],
            ],
        ];

        DB::transaction(function () use ($pools): void {
            $divisions = DB::table('divisions')->whereIn('slug', array_keys($pools))->pluck('id', 'slug');
            $now = now();

            foreach ($pools as $slug => $pool) {
                if (! $divisions->has($slug)) {
                    continue;
                }

                $rows = collect($pool['maps'])->map(fn (string $name, string $mapSlug): array => [
                    'division_id' => $divisions[$slug],
                    'slug' => $mapSlug,
                    'name' => $name,
                    'is_active' => true,
                    'provenance' => $pool['provenance'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all();

                DB::table('scrim_maps')->insertOrIgnore($rows);
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Scrim domain migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
