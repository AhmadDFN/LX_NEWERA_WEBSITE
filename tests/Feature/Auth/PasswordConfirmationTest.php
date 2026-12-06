<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/ConfirmPassword'),
    );
});

test('password confirmation requires authentication', function () {
    $response = $this->get(route('password.confirm'));

    $response->assertRedirect(route('login'));
});

test('a username-only superadmin can confirm their current password', function () {
    $user = User::factory()->create([
        'username' => 'iRzell',
        'role' => UserRole::Superadmin,
        'email' => null,
        'email_verified_at' => null,
    ]);

    $this->actingAs($user)
        ->post(route('password.confirm.store'), ['password' => 'incorrect'])
        ->assertSessionHasErrors('password')
        ->assertSessionMissing('auth.password_confirmed_at');

    $this->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('auth.password_confirmed_at');
});
