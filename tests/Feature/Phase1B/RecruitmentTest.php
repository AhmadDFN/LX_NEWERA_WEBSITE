<?php

use App\Models\SiteSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('publishes only the configured registration link while open', function () {
    $form = 'https://example.test/register';
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->patch('/management/settings', [
        'recruitment_open' => '1', 'recruitment_url' => $form,
    ])->assertSessionHasNoErrors();
    auth()->logout();
    $this->get('/recruitment')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Recruitment')->where('recruitmentOpen', true)->where('recruitmentUrl', $form)
        ->missing('management')->missing('rosterPreview'));
    $this->actingAs($manager)->patch('/management/settings', ['recruitment_open' => '0'])->assertSessionHasNoErrors();
    auth()->logout();
    expect(SiteSetting::findOrFail(1)->recruitment_url)->toBe($form);
    $this->get('/recruitment')->assertInertia(fn (Assert $page) => $page
        ->where('recruitmentOpen', false)->where('recruitmentUrl', null));
});

it('blocks unsafe or missing registration destinations at write and read', function (?string $url) {
    SiteSetting::query()->updateOrCreate(['id' => 1], ['recruitment_open' => true, 'recruitment_url' => $url]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('recruitmentOpen', false));
    $this->get('/recruitment')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('recruitmentOpen', false)->where('recruitmentUrl', null));
    $this->actingAs(User::factory()->create(['role' => 'management']))->patch('/management/settings', [
        'recruitment_open' => '1', 'recruitment_url' => $url,
    ])->assertSessionHasErrors('recruitment_url');
})->with([null, '   ', 'javascript:alert(1)', '//example.test', 'https://login:pass@example.test/form']);
