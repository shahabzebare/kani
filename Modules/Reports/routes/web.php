<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Reports\Http\Controllers\CourseGradesController;
use Modules\Reports\Http\Controllers\CourseInactiveController;
use Modules\Reports\Http\Controllers\CourseMissingController;
use Modules\Reports\Http\Controllers\ReportsController;
use Modules\Reports\Http\Controllers\UnitGradesController;
use Modules\Reports\Http\Controllers\UnitInactiveController;
use Modules\Reports\Http\Controllers\UnitMissingController;

Route::middleware('auth')->group(function (): void {
    Route::get('courses/{course}/reports', [ReportsController::class, 'course'])->whereNumber('course')->name('courses.reports');

    Route::prefix('courses/{course}/reports')->name('courses.reports.')->whereNumber('course')->group(function (): void {
        Route::get('missing', [CourseMissingController::class, 'show'])->name('missing');
        Route::get('missing/export', [CourseMissingController::class, 'export'])->name('missing.export');
        Route::get('grades', [CourseGradesController::class, 'show'])->name('grades');
        Route::get('grades/export', [CourseGradesController::class, 'export'])->name('grades.export');
        Route::get('inactive', [CourseInactiveController::class, 'show'])->name('inactive');
        Route::get('inactive/export', [CourseInactiveController::class, 'export'])->name('inactive.export');
    });

    Route::get('admin/reports', [ReportsController::class, 'units'])->name('admin.reports');

    Route::prefix('admin/reports')->name('admin.reports.')->group(function (): void {
        Route::get('missing', [UnitMissingController::class, 'show'])->name('missing');
        Route::get('missing/export', [UnitMissingController::class, 'export'])->name('missing.export');
        Route::get('grades', [UnitGradesController::class, 'show'])->name('grades');
        Route::get('grades/export', [UnitGradesController::class, 'export'])->name('grades.export');
        Route::get('inactive', [UnitInactiveController::class, 'show'])->name('inactive');
        Route::get('inactive/export', [UnitInactiveController::class, 'export'])->name('inactive.export');
    });
});
