<?php

use App\Models\Division;
use App\Models\ScrimMap;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds every scrim division with its owner-approved map pool', function () {
    $pools = [
        'warfare' => [
            'provenance' => 'owner-confirmed',
            'maps' => [
                'Ascension', 'Cracked', 'Threshold', 'Trench Lines', 'Trainwreck', 'Cyclone', 'Fault',
                'Aftershock', 'Zenith Port', 'The Mog', 'Coliseum', 'Monument', 'Knife Edge', 'Shafted',
            ],
        ],
        'detonation' => [
            'provenance' => 'owner-approved:bloxodes-2026-11-22',
            'maps' => ['Power Station', 'Shariq Manor', 'Transit'],
        ],
        'operation' => [
            'provenance' => 'owner-approved:bloxodes-2026-11-22',
            'maps' => ['Zero Dam', 'Layali Grove', 'Space City', 'Brakkesh', 'Tide Prison', 'AZ3'],
        ],
    ];

    foreach ($pools as $slug => $pool) {
        $division = Division::query()->where('slug', $slug)->sole();
        $maps = ScrimMap::query()->where('division_id', $division->id)->orderBy('id')->get();

        expect($maps->pluck('name')->all())->toBe($pool['maps'])
            ->and($maps->where('is_active', true)->count())->toBe(count($pool['maps']))
            ->and($maps->pluck('provenance')->unique()->all())->toBe([$pool['provenance']]);
    }

    expect(ScrimMap::query()->count())->toBe(23);
});
