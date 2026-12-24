<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FonnteConfigSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        DB::table('fonnte_configs')->insertOrIgnore([
            ['key' => 'enabled', 'value' => '0', 'description' => 'Fonnte send gate', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'target', 'value' => '120363420505019080@g.us', 'description' => 'WhatsApp target group', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
