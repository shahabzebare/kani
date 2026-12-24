<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Grades\Http\Controllers\CategoryController;
use Modules\Grades\Http\Controllers\ColumnController;
use Modules\Grades\Http\Controllers\GradesController;
use Modules\Grades\Http\Controllers\HistoryController;
use Modules\Grades\Http\Controllers\MarkController;
use Modules\Grades\Http\Controllers\SetupController;

Route::middleware('auth')->group(function (): void {
    Route::get('grades', [GradesController::class, 'index'])->name('grades.index');

    Route::prefix('courses/{course}/grades')->name('grades.')->whereNumber(['course', 'column', 'category', 'user'])->group(function (): void {
        Route::get('/', [GradesController::class, 'show'])->name('show');
        Route::get('export', [GradesController::class, 'export'])->name('export');
        Route::get('history', HistoryController::class)->name('history');
        Route::get('students/{user}', [GradesController::class, 'student'])->name('student');
        Route::get('setup', [SetupController::class, 'index'])->name('setup');
        Route::put('settings', [SetupController::class, 'update'])->name('settings');
        Route::post('retry', [SetupController::class, 'retry'])->name('retry');

        Route::post('columns', [ColumnController::class, 'store'])->name('columns.store');
        Route::prefix('columns/{column}')->name('columns.')->group(function (): void {
            Route::get('/', [MarkController::class, 'index'])->name('show');
            Route::put('/', [ColumnController::class, 'update'])->name('update');
            Route::delete('/', [ColumnController::class, 'destroy'])->name('destroy');
            Route::put('position', [ColumnController::class, 'move'])->name('move');
            Route::put('release', [ColumnController::class, 'release'])->name('release');
            Route::put('lock', [ColumnController::class, 'lock'])->name('lock');
            Route::put('marks', [MarkController::class, 'store'])->name('marks');
            Route::get('students/{user}', [MarkController::class, 'show'])->name('mark');
            Route::put('students/{user}', [MarkController::class, 'update'])->name('mark.update');
        });

        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::prefix('categories/{category}')->name('categories.')->group(function (): void {
            Route::put('/', [CategoryController::class, 'update'])->name('update');
            Route::delete('/', [CategoryController::class, 'destroy'])->name('destroy');
            Route::put('position', [CategoryController::class, 'move'])->name('move');
            Route::put('release', [CategoryController::class, 'release'])->name('release');
            Route::put('weights', [CategoryController::class, 'weights'])->name('weights');
        });
    });
});
