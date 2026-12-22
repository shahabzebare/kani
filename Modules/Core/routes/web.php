<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\HomeController;
use Modules\Core\Http\Controllers\PreferencesController;

Route::get('/', HomeController::class)->name('home');
Route::put('preferences', [PreferencesController::class, 'update'])->name('preferences.update');
