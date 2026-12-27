<?php

use App\Http\Controllers\Admin\ScrimMediaController;
use Illuminate\Support\Facades\Route;

Route::prefix('management/scrims/{match}/media')->where(['match' => '[0-9]+'])->controller(ScrimMediaController::class)->group(function () {
    Route::get('/', 'index')->name('scrim.media.index');
    Route::post('/', 'store')->middleware('throttle:15,1')->name('scrim.media.store');
    Route::get('{media}/download', 'download')->whereNumber('media')->name('scrim.media.download');
    Route::get('{media}/preview', 'preview')->whereNumber('media')->name('scrim.media.preview');
});
