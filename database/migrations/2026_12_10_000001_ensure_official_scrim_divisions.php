<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // These are the existing canonical modes, not example roster data.
        DB::transaction(function (): void {
            foreach (['warfare' => 'Havoc Warfare', 'detonation' => 'Detonation 5v5', 'operation' => 'Hazard Operations 3v3'] as $slug => $name) {
                if (! DB::table('divisions')->where('slug', $slug)->exists()) {
                    DB::table('divisions')->insert([
                        'slug' => $slug,
                        'name' => $name,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Official division catalog repair is forward-only. Use a forward fix or restore a verified backup.');
    }
};
