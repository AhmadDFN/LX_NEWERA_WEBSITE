<?php

use App\Http\Controllers\Admin\GovernanceController;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('api/superadmin/system/governance')->middleware([
    'web', 'auth', EnsureRole::class.':superadmin', EnsurePrivilegedAuthentication::class, 'throttle:30,1',
])->group(function () {
    Route::post('preview', [GovernanceController::class, 'preview']);
    Route::post('/', [GovernanceController::class, 'store']);
});
