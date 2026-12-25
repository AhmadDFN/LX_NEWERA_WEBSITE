<?php

use App\Http\Controllers\Admin\ScrimScheduleController;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::patch('/management/scrims/{match}/start-game', [ScrimScheduleController::class, 'startGame'])
    ->whereNumber('match')
    ->middleware([EnsureRole::class.':management,superadmin', EnsurePrivilegedAuthentication::class, 'throttle:30,1'])
    ->name('management.scrims.start-game');
