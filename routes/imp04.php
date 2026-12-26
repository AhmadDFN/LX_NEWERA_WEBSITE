<?php

use App\Http\Controllers\Admin\ScrimScheduleController;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

foreach (['management' => 'management,superadmin', 'superadmin' => 'superadmin'] as $area => $roles) {
    Route::middleware(['auth', EnsureRole::class.':'.$roles, EnsurePrivilegedAuthentication::class, 'throttle:30,1'])
        ->prefix($area.'/scrims/{match}')->where(['match' => '[0-9]+'])->name($area.'.scrims.')
        ->group(function () {
            Route::put('start-game', [ScrimScheduleController::class, 'startGame'])->name('start-game.update');
            Route::put('rsvp-deadline', [ScrimScheduleController::class, 'extend'])->name('rsvp-deadline');
        });
}
