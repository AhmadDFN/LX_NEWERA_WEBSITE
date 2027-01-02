<?php

use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

it('serves the branded landing with safe empty state while Part 1B tables are absent', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->has('recruitmentOpen')
        ->has('recruitmentUrl')
        ->has('rosterPreview', 0)
        ->has('upcomingEvents', 0)
        ->has('sponsors', 0)
        ->has('management.members', 0)
        ->where('management.leader', null)
        ->has('legacy', 0)
        ->has('achievements', 0)
        ->where('recruitmentOpen', false)
        ->where('recruitmentUrl', null)
        ->where('rosterPreview', [])
        ->where('upcomingEvents', [])
        ->where('sponsors', [])
    );
});

it('keeps the closed recruitment CTA explicit in Home props', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->where('recruitmentOpen', false)
        ->where('recruitmentUrl', null)
        ->has('sponsors', 0)
    );
});

it('serves page props needed to render the landing empty states and closed CTA', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->where('recruitmentOpen', false)
        ->where('recruitmentUrl', null)
        ->where('upcomingEvents', [])
        ->where('sponsors', [])
    );
});

it('maps editorial content while ignoring the legacy public events table', function () {
    Schema::create('achievements', function ($table) {
        $table->id();
        $table->string('title');
        $table->string('source_url')->nullable();
        $table->boolean('is_verified');
    });
    Schema::create('events', function ($table) {
        $table->id();
        $table->string('title');
        $table->string('starts_at');
        $table->boolean('is_active');
    });
    Schema::create('sponsors', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('logo_path')->nullable();
        $table->boolean('is_active');
    });
    DB::table('achievements')->insert(['title' => 'Verified win', 'source_url' => 'https://example.test/evidence', 'is_verified' => true]);
    DB::table('events')->insert(['title' => 'Upcoming match', 'starts_at' => '2026-12-10', 'is_active' => true]);
    DB::table('sponsors')->insert(['name' => 'Partner', 'logo_path' => 'images/partner.webp', 'is_active' => true]);

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('achievements.0.source', 'https://example.test/evidence')
        ->where('upcomingEvents', [])
        ->where('sponsors.0.logoUrl', asset('images/partner.webp'))
    );
});

it('shows only upcoming or ongoing confirmed Scrim slots without private fields', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-02 13:00:00 UTC'));

    Schema::create('calendar_events', function ($table) {
        $table->id();
        $table->string('category');
        $table->string('status');
        $table->dateTime('starts_at');
        $table->dateTime('ends_at');
        $table->string('title');
        $table->string('opponent');
        $table->string('notes');
    });

    $slot = [
        'category' => 'scrim',
        'status' => 'confirmed',
        'starts_at' => '2027-01-02 12:30:00',
        'ends_at' => '2027-01-02 14:00:00',
        'title' => 'Internal-title',
        'opponent' => 'Private-opponent',
        'notes' => 'Private-notes',
    ];
    DB::table('calendar_events')->insert([
        $slot,
        $slot,
        array_replace($slot, ['starts_at' => '2027-01-03 16:00:00', 'ends_at' => '2027-01-03 18:00:00']),
        array_replace($slot, ['status' => 'tentative']),
        array_replace($slot, ['status' => 'cancelled']),
        array_replace($slot, ['status' => 'completed']),
        array_replace($slot, ['category' => 'meeting']),
        array_replace($slot, ['ends_at' => '2027-01-02 12:45:00']),
        array_replace($slot, ['starts_at' => '2027-03-01 12:30:00', 'ends_at' => '2027-03-01 14:00:00']),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('upcomingEvents', [
            ['startsAt' => '2027-01-02T19:30', 'endsAt' => '2027-01-02T21:00'],
            ['startsAt' => '2027-01-03T23:00', 'endsAt' => '2027-01-04T01:00'],
        ]))
        ->assertDontSee('Private-opponent')
        ->assertDontSee('Internal-title')
        ->assertDontSee('Private-notes');
});

it('keeps recruitment closed when the form URL column is absent', function () {
    Schema::create('site_settings', function ($table) {
        $table->id();
        $table->boolean('recruitment_open');
    });
    DB::table('site_settings')->insert(['recruitment_open' => true]);

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('recruitmentOpen', false)
        ->where('recruitmentUrl', null)
    );
});

it('serves the active and consented public roster preview only', function () {
    Schema::create('player_profiles', function ($table) {
        $table->id();
        $table->string('ign');
        $table->string('avatar_path')->nullable();
        $table->boolean('publish_consent');
        $table->string('status');
        $table->string('account_uid')->nullable();
    });
    DB::table('player_profiles')->insert([
        ['id' => 1, 'ign' => 'Approved', 'avatar_path' => 'images/Pengurus/Asa.webp', 'publish_consent' => true, 'status' => 'active', 'account_uid' => 'PRIVATE'],
        ['id' => 2, 'ign' => 'NoConsent', 'avatar_path' => 'images/Pengurus/Asbak.webp', 'publish_consent' => false, 'status' => 'active', 'account_uid' => 'PRIVATE'],
        ['id' => 3, 'ign' => 'Inactive', 'avatar_path' => 'images/Pengurus/Cha.webp', 'publish_consent' => true, 'status' => 'inactive', 'account_uid' => 'PRIVATE'],
        ['id' => 4, 'ign' => 'LegacyPng', 'avatar_path' => 'images/Pengurus/Asa.png', 'publish_consent' => true, 'status' => 'active', 'account_uid' => 'PRIVATE'],
    ]);

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('rosterPreview.0.ign', 'Approved')
        ->has('rosterPreview', 2)
        ->where('rosterPreview.1.ign', 'LegacyPng')
        ->where('rosterPreview.1.avatarUrl', null)
        ->missing('rosterPreview.0.account_uid')
    );
});

it('returns safe empty props when only a partial roster table exists', function () {
    Schema::create('player_profiles', function ($table) {
        $table->id();
        $table->string('ign');
    });

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('recruitmentOpen', false)
        ->where('rosterPreview', [])
    );
    $this->get(route('roster.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('categories', 6)
        ->where('membersByCategory.management', [])
        ->where('membersByCategory.warfare', [])
        ->where('membersByCategory.detonation', [])
        ->where('membersByCategory.operation', [])
        ->where('membersByCategory.casual', [])
        ->where('membersByCategory.all', [])
    );
});

it('serves all six roster categories and empty member lists for the UI', function () {
    $this->get(route('roster.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Roster/Index')
        ->where('categories.0.label', 'Management')
        ->where('categories.1.label', 'Warfare')
        ->where('categories.2.label', 'Detonation')
        ->where('categories.3.label', 'Operation')
        ->where('categories.4.label', 'Casual')
        ->where('categories.5.label', 'All Members')
        ->where('membersByCategory.all', [])
    );
});

it('serves all six public roster categories with empty collections before migrations', function () {
    $this->get(route('roster.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Roster/Index')
        ->has('categories', 6)
        ->where('categories.0.key', 'management')
        ->where('categories.5.key', 'all')
        ->where('membersByCategory.management', [])
        ->where('membersByCategory.warfare', [])
        ->where('membersByCategory.detonation', [])
        ->where('membersByCategory.operation', [])
        ->where('membersByCategory.casual', [])
        ->where('membersByCategory.all', [])
    );
});

it('excludes private profile fields from public roster props and separates management title', function () {
    Schema::create('player_profiles', function ($table) {
        $table->id();
        $table->string('ign');
        $table->string('avatar_path')->nullable();
        $table->boolean('publish_consent');
        $table->string('status');
        $table->foreignId('user_id')->nullable();
        $table->string('title')->nullable();
        $table->string('account_uid')->nullable();
        $table->string('province')->nullable();
        $table->string('city')->nullable();
        $table->boolean('is_ladies')->default(false);
        $table->json('vehicle_specialties')->nullable();
    });
    Schema::create('users', function ($table) {
        $table->id();
        $table->string('role');
    });
    Schema::create('divisions', function ($table) {
        $table->id();
        $table->string('slug');
    });
    Schema::create('division_placements', function ($table) {
        $table->id();
        $table->foreignId('player_profile_id');
        $table->foreignId('division_id');
    });

    DB::table('users')->insert([
        ['id' => 1, 'role' => 'management'],
        ['id' => 2, 'role' => 'user'],
    ]);
    DB::table('divisions')->insert([
        ['id' => 1, 'slug' => 'warfare'],
        ['id' => 2, 'slug' => 'detonation'],
    ]);
    DB::table('division_placements')->insert([
        ['player_profile_id' => 1, 'division_id' => 1],
        ['player_profile_id' => 1, 'division_id' => 1],
        ['player_profile_id' => 1, 'division_id' => 2],
    ]);

    DB::table('player_profiles')->insert([
        ['id' => 1, 'ign' => 'PublicMember', 'avatar_path' => 'images/Pengurus/Asa.png', 'publish_consent' => true, 'status' => 'active', 'user_id' => 1, 'title' => 'Founder', 'account_uid' => 'PRIVATE-UID', 'province' => 'PRIVATE', 'city' => 'PRIVATE', 'is_ladies' => true, 'vehicle_specialties' => '["MBT"]'],
        ['id' => 2, 'ign' => 'NoConsent', 'avatar_path' => 'images/Pengurus/Asbak.webp', 'publish_consent' => false, 'status' => 'active', 'user_id' => 2, 'title' => null, 'account_uid' => 'PRIVATE-UID-2', 'province' => null, 'city' => null, 'is_ladies' => false, 'vehicle_specialties' => null],
    ]);

    $this->get(route('roster.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Roster/Index')
        ->where('membersByCategory.management.0.ign', 'PublicMember')
        ->where('membersByCategory.management.0.title', 'Founder')
        ->where('membersByCategory.all.0.ign', 'PublicMember')
        ->where('membersByCategory.all.0.avatarUrl', null)
        ->has('membersByCategory.all', 1)
        ->where('membersByCategory.warfare.0.ign', 'PublicMember')
        ->where('membersByCategory.detonation.0.ign', 'PublicMember')
        ->where('membersByCategory.management.0.title', 'Founder')
        ->missing('membersByCategory.all.0.title')
        ->missing('membersByCategory.all.0.account_uid')
        ->missing('membersByCategory.all.0.province')
        ->missing('membersByCategory.all.0.city')
        ->missing('membersByCategory.all.0.is_ladies')
        ->missing('membersByCategory.all.0.vehicle_specialties')
    );
});

it('opens LX Draft for guests and accepts no player names', function () {
    $this->get('/draft')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Draft'));
    $this->post('/draft', ['players' => ['Contoh']])->assertMethodNotAllowed();
});
