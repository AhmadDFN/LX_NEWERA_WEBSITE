<?php

use App\Http\Controllers\Discord\InteractionController;
use Illuminate\Support\Facades\Route;

Route::post('/discord/interactions', InteractionController::class)->name('discord.interactions');
