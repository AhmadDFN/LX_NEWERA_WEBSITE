<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RosterController;
use App\Http\Controllers\ViewAsController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/roster', RosterController::class)->name('roster.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::post('/view-as', [ViewAsController::class, 'store']);
    Route::delete('/view-as', [ViewAsController::class, 'destroy']);

    foreach (['management' => 'management,superadmin', 'superadmin' => 'superadmin'] as $area => $roles) {
        Route::prefix($area)->name($area.'.')->middleware(EnsureRole::class.':'.$roles)->group(function () use ($area) {
            Route::inertia('/', 'admin/Overview', ['area' => $area])->name('overview');
            Route::resource('accounts', AccountController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['accounts' => 'account']);
            Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
            Route::get('/logs/{log}', [ActivityLogController::class, 'show'])->whereNumber('log')->name('logs.show');
        });
    }
});

require __DIR__.'/settings.php';
