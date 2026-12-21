<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['warfare' => 'Havoc Warfare', 'detonation' => 'Detonation 5v5', 'operation' => 'Hazard Operations 3v3'] as $slug => $name) {
            Division::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
        SiteSetting::unguarded(fn () => SiteSetting::firstOrCreate(['id' => 1], ['recruitment_open' => false, 'recruitment_url' => null]));
        $this->call(FonnteConfigSeeder::class);
    }
}
