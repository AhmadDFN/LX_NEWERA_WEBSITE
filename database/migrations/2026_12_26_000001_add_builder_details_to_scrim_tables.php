<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Builder detail slice: series settings, per-game side and management-private
     * contacts. Every column is additive with a safe default so existing rows keep
     * their current meaning.
     */
    public function up(): void
    {
        Schema::table('scrim_matches', function (Blueprint $table) {
            $table->string('series_kind', 8)->default('fixed');
            $table->unsignedSmallInteger('series_count')->default(1);
            $table->text('negotiation_notes')->nullable();
        });

        Schema::table('scrim_games', function (Blueprint $table) {
            $table->string('side', 8)->nullable();
        });

        Schema::create('scrim_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrim_match_id');
            $table->foreignId('division_id');
            $table->unsignedTinyInteger('position');
            $table->string('channel', 24);
            $table->string('label', 80)->nullable();
            $table->text('value');
            $table->timestamps();
            $table->foreign(['scrim_match_id', 'division_id'])->references(['id', 'division_id'])->on('scrim_matches')->restrictOnDelete();
            $table->unique(['scrim_match_id', 'position']);
            $table->index(['scrim_match_id', 'division_id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Scrim builder detail migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
