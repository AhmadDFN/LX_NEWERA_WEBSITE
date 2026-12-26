<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

it('leaves campaign selection to the featured endpoint', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->missing('allianceCampaign'));
    $this->getJson('/alliance/featured')->assertOk()->assertExactJson(['campaign' => null]);
});

it('links open recruitment to the status page without exposing the form on Home', function () {
    Schema::create('site_settings', function ($table) {
        $table->id();
        $table->boolean('recruitment_open');
        $table->string('recruitment_url');
    });
    DB::table('site_settings')->insert(['recruitment_open' => true, 'recruitment_url' => 'https://example.org/form']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('recruitmentOpen', true)
        ->where('recruitmentUrl', '/recruitment'));
});
