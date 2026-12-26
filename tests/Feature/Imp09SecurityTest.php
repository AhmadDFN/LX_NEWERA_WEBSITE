<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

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
