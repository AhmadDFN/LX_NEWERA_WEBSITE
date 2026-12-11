<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrim_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained()->restrictOnDelete();
            $table->string('slug', 100);
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->string('provenance', 64)->nullable();
            $table->timestamps();
            $table->unique(['division_id', 'slug']);
            $table->unique(['id', 'division_id']);
        });

        Schema::create('scrim_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_event_id')->nullable()->unique()->constrained('calendar_events')->restrictOnDelete();
            $table->foreignId('division_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->nullable();
            $table->foreign(['team_id', 'division_id'])->references(['id', 'division_id'])->on('teams')->restrictOnDelete();
            $table->string('status', 24)->default('BID')->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['id', 'division_id']);
            $table->index(['division_id', 'status']);
            $table->index(['team_id', 'division_id']);
        });

        Schema::create('scrim_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrim_match_id');
            $table->foreignId('division_id');
            $table->foreignId('scrim_map_id')->nullable();
            $table->unsignedSmallInteger('game_number');
            $table->string('status', 24)->default('pending')->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->foreign(['scrim_match_id', 'division_id'])->references(['id', 'division_id'])->on('scrim_matches')->restrictOnDelete();
            $table->foreign(['scrim_map_id', 'division_id'])->references(['id', 'division_id'])->on('scrim_maps')->restrictOnDelete();
            $table->unique(['scrim_match_id', 'game_number']);
            $table->index(['scrim_match_id', 'division_id']);
            $table->index(['scrim_map_id', 'division_id']);
            $table->index(['scrim_match_id', 'status']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Scrim domain migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
