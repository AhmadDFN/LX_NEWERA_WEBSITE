<?php

use App\Http\Controllers\Admin\ScrimMediaController;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsurePrivilegedAuthentication::class])->controller(ScrimMediaController::class)
    ->where(['match' => '[0-9]+', 'media' => '[0-9]+'])->group(function () {
        Route::patch('/management/scrims/{match}/media/{media}/visibility', 'visibility')
            ->middleware([EnsureRole::class.':management,superadmin', 'throttle:30,1'])->name('scrim.media.visibility');
        Route::prefix('scrims/{match}/media')->middleware(EnsureRole::class.':user,management,superadmin')->group(function () {
            Route::get('/', 'published')->name('scrim.media.published');
            Route::get('{media}/download', 'attachment')->name('scrim.media.attachment');
            Route::get('{media}/preview', 'memberPreview')->name('scrim.media.member-preview');
        });
    });
