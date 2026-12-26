<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('rejects web mutations during View As before validation', function (string $method, string $uri) {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);

    $this->actingAs($owner)->withSession(['view_as' => 'management'])
        ->call($method, $uri, ['role' => 'user'])
        ->assertForbidden()->assertSessionHas('view_as', 'management');
})->with([
    ['POST', '/view-as'],
    ['PATCH', '/settings/profile'],
    ['PUT', '/settings/password'],
    ['DELETE', '/settings/profile'],
    ['POST', '/management/calendar'],
]);

it('prevents email verification through a signed preview link', function (string $method) {
    $manager = User::factory()->unverified()->create(['role' => 'management']);
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), [
        'id' => $manager->id,
        'hash' => sha1($manager->email),
    ]);

    $this->actingAs($manager)->withSession(['view_as' => 'user'])->call($method, $url)->assertForbidden();
    expect($manager->refresh()->hasVerifiedEmail())->toBeFalse();
})->with(['GET', 'HEAD']);

it('prevents security settings from resetting pending two-factor setup in preview', function () {
    $manager = User::factory()->create(['role' => 'management', 'two_factor_confirmed_at' => null, 'two_factor_secret' => encrypt('fixture')]);

    $this->actingAs($manager)->withSession(['view_as' => 'user', 'auth.password_confirmed_at' => time()])
        ->get('/settings/security')->assertForbidden();
    expect($manager->refresh()->two_factor_secret)->not->toBeNull();
});

it('allows reading and exiting View As before resuming writes', function () {
    $owner = User::factory()->create(['role' => 'superadmin', 'username' => 'iRzell']);

    $this->actingAs($owner)->withSession(['view_as' => 'user'])->get('/settings/profile')->assertOk();
    $this->delete('/view-as')->assertRedirect('/superadmin')->assertSessionMissing('view_as');
    $this->post('/view-as', ['role' => 'management'])->assertRedirect('/management');
});

it('allows logout during View As', function () {
    $manager = User::factory()->create(['role' => 'management']);

    $this->actingAs($manager)->withSession(['view_as' => 'user'])->post('/logout')->assertSessionMissing('view_as');
    $this->assertGuest();
});
