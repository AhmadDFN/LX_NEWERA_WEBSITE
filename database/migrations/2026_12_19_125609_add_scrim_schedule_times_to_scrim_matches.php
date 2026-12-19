<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('scrim_matches', function (Blueprint $table) {
            $table->string('opponent', 120)->nullable();
            $table->dateTime('open_room_at')->nullable();
            $table->dateTime('scheduled_ends_at')->nullable();
            $table->index(['team_id', 'open_room_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Scrim schedule migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
