<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrim_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrim_match_id')->constrained('scrim_matches')->restrictOnDelete();
            $table->foreignId('scrim_game_id')->nullable()->constrained('scrim_games')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('path')->nullable()->unique();
            $table->string('vod_url')->nullable();
            $table->unsignedInteger('bytes')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('Scrim media history is forward-only.');
    }
};
