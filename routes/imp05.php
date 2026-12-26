<?php

use App\Http\Controllers\Admin\ScrimResultsController;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureRole::class.':management,superadmin', EnsurePrivilegedAuthentication::class])
    ->prefix('management/scrims/{match}/results')->where(['match' => '[0-9]+'])->group(function () {
        Route::post('finalize', [ScrimResultsController::class, 'finalize'])->middleware('throttle:30,1')->name('management.scrims.results.finalize');
        Route::get('history', [ScrimResultsController::class, 'history'])->name('management.scrims.results.history');
    });
