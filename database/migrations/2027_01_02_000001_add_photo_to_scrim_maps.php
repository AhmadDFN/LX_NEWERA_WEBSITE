<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrim_maps', function (Blueprint $table) {
            $table->uuid('photo_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scrim_maps', fn (Blueprint $table) => $table->dropColumn('photo_id'));
    }
};
