<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_profiles', function (Blueprint $table) {
            $table->string('official_staff_key', 40)->nullable()->unique();
            $table->string('staff_division', 100)->nullable();
            $table->unsignedSmallInteger('staff_display_order')->nullable();
            $table->boolean('staff_is_leader')->default(false);
        });

        foreach (['achievements', 'sponsors'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('official_key', 40)->nullable()->unique();
            });
        }

        Schema::create('legacy_entries', function (Blueprint $table) {
            $table->id();
            $table->string('official_key', 40)->nullable()->unique();
            $table->string('phase', 100);
            $table->string('title');
            $table->text('body');
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('LX content migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
