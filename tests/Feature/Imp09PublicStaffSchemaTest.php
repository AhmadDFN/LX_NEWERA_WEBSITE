<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

it('omits public staff when a join or projection key is absent', function (string $missing) {
    Schema::create('users', function (Blueprint $table) use ($missing) {
        if ($missing !== 'users') {
            $table->id();
        }
        $table->string('role');
    });
    Schema::create('player_profiles', function (Blueprint $table) use ($missing) {
        if ($missing !== 'profiles') {
            $table->id();
        }
        $table->integer('user_id');
        $table->string('ign');
        $table->string('title');
        $table->string('avatar_path');
        $table->string('status');
        $table->boolean('publish_consent');
    });
    Schema::create('division_placements', function (Blueprint $table) {
        $table->integer('player_profile_id');
        $table->integer('division_id');
    });
    Schema::create('divisions', function (Blueprint $table) {
        $table->id();
        $table->string('slug');
    });

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('management.leader', null)->where('management.members', []));
    $this->get('/roster')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('membersByCategory.management', []));
})->with(['users', 'profiles']);
