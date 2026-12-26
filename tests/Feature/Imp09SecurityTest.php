<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('keeps operator profile validation messages out of preview', function (string $role) {
    $owner = User::factory()->make(['role' => 'superadmin']);
    $request = Request::create('/settings/profile');
    $request->setUserResolver(fn () => $owner);
    $request->setLaravelSession(session()->driver());
    $request->session()->put('view_as', $role);
    $request->session()->put('errors', (new ViewErrorBag)->put('default', new MessageBag([
        'email' => ['Invalid '.$owner->email],
        'username' => ['Invalid '.$owner->username],
        'other' => ['visible'],
    ])));

    $errors = app(HandleInertiaRequests::class)->resolveValidationErrors($request);
    expect((array) $errors)->toBe(['other' => 'visible']);
})->with(['management', 'user']);

it('guides an admin without two-factor instead of a bare 403', function (string $step, array $attributes) {
    config(['lx.enforce_privileged_authentication' => true]);
    $admin = User::factory()->withTwoFactor()->create(['role' => 'management'])->forceFill($attributes);
    $admin->save();
    $this->actingAs($admin)->get('/battle-records')->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('SecurityRequired')->where('step', $step)
            ->missing('records')->missing('divisionsStats'));
})->with([
    ['email', ['email_verified_at' => null]],
    ['two-factor', ['two_factor_secret' => null, 'two_factor_confirmed_at' => null]],
    ['sign-in', []],
]);

it('keeps inactive users forbidden', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $response = $this->actingAs(User::factory()->create(['role' => 'management', 'is_active' => false]))->get('/battle-records');
    expect($response->isOk())->toBeFalse();
    $response->assertDontSee('SecurityRequired');
});
