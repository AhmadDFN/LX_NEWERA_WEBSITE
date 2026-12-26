<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

it('keeps recruitment closed without complete settings schema', function () {
    $closed = fn (Assert $page) => $page->component('Recruitment')
        ->where('recruitmentOpen', false)->where('recruitmentUrl', null);
    $this->get('/recruitment')->assertOk()->assertInertia($closed);
    Schema::create('site_settings', function (Blueprint $table) {
        $table->id();
        $table->boolean('recruitment_open');
    });
    $this->get('/recruitment')->assertOk()->assertInertia($closed);
});
