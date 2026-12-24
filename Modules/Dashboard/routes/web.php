<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\DeadlineController;

Route::get('deadlines', DeadlineController::class)->middleware('auth')->name('deadlines');
