<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id();
            $t->boolean('recruitment_open')->default(false);
            $t->text('recruitment_url')->nullable();
            $t->timestamps();
        });
        Schema::create('divisions', function (Blueprint $t) {
            $t->id();
            $t->enum('slug', ['warfare', 'detonation', 'operation'])->unique();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('teams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('division_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->timestamps();
            $t->unique(['id', 'division_id']);
            $t->unique(['division_id', 'name']);
        });
        Schema::create('player_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('ign')->unique();
            $t->string('title')->nullable();
            $t->string('avatar_path')->nullable();
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->enum('pathway', ['competitive', 'trial', 'casual']);
            $t->boolean('publish_consent')->default(false);
            $t->string('province')->nullable();
            $t->string('city')->nullable();
            $t->enum('primary_role', ['Assault', 'Engineer', 'Medic', 'Recon'])->nullable();
            $t->json('secondary_roles')->nullable();
            $t->boolean('is_vehicle_user')->default(false);
            $t->json('vehicle_specialties')->nullable();
            $t->boolean('is_ladies')->default(false);
            $t->timestamps();
        });
        Schema::create('player_game_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('player_profile_id')->constrained()->cascadeOnDelete();
            $t->string('game_slug', 64)->default('delta-force');
            $t->string('account_uid');
            $t->unique(['game_slug', 'account_uid']);
            $t->timestamps();
        });
        Schema::create('division_placements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('player_profile_id')->constrained()->cascadeOnDelete();
            $t->foreignId('division_id')->constrained()->restrictOnDelete();
            $t->foreignId('team_id');
            $t->foreign(['team_id', 'division_id'])->references(['id', 'division_id'])->on('teams')->restrictOnDelete();
            $t->enum('slot', ['starter', 'substitute']);
            $t->string('squad_code', 32)->nullable();
            $t->unique(['player_profile_id', 'division_id']);
            $t->timestamps();
        });
        Schema::create('achievements', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('source_url')->nullable();
            $t->boolean('is_verified')->default(false);
            $t->timestamps();
        });
        Schema::create('sponsors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('logo_path')->nullable();
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('actor_snapshot');
            $t->string('actor_role', 16);
            $t->string('module', 64);
            $t->string('action', 80);
            $t->string('subject_type', 100)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->text('summary');
            $t->json('changes');
            $t->ipAddress('ip_address')->nullable();
            $t->timestamp('created_at');
            $t->index(['actor_role', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'sponsors', 'achievements', 'division_placements', 'player_game_accounts', 'player_profiles', 'teams', 'divisions', 'site_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
