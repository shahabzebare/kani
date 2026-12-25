<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Controllers\HomeController;
use Modules\Core\Http\Controllers\OfflinePageController;
use Modules\Core\Http\Controllers\PreferencesController;
use Modules\Core\Http\Controllers\SearchController;

Route::get('/', HomeController::class)->name('home');
Route::put('preferences', [PreferencesController::class, 'update'])->name('preferences.update');
Route::get('search', SearchController::class)->middleware(['auth', 'throttle:search'])->name('search');
Route::get('offline', OfflinePageController::class)->withoutMiddleware('web')->name('offline');

// Gives an unknown address a session, so that the error page knows the person's language and navigation.
Route::fallback(fn () => abort(404));
