<?php

use App\Http\Controllers\Admin\ScrimResultsController;
use Illuminate\Support\Facades\Route;

Route::get('/management/scrims/{match}/results', [ScrimResultsController::class, 'show'])->whereNumber('match')->name('management.scrims.results.show');
Route::put('/management/scrims/{match}/results', [ScrimResultsController::class, 'update'])->whereNumber('match')->name('management.scrims.results.update');
