<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Assignments\Http\Controllers\AssignmentController;
use Modules\Assignments\Http\Controllers\ExtensionController;
use Modules\Assignments\Http\Controllers\GradingController;
use Modules\Assignments\Http\Controllers\LateRulesController;
use Modules\Assignments\Http\Controllers\QueueController;
use Modules\Assignments\Http\Controllers\SubmissionController;

Route::middleware('auth')->group(function (): void {
    Route::get('courses/{course}/assignments', [AssignmentController::class, 'index'])->whereNumber('course')->name('assignments.index');
    Route::get('sections/{section}/assignments/create', [AssignmentController::class, 'create'])->whereNumber('section')->name('assignments.create');
    Route::post('sections/{section}/assignments', [AssignmentController::class, 'store'])->whereNumber('section')->name('assignments.store');

    Route::prefix('assignments/{item}')->name('assignments.')->whereNumber(['item', 'student'])->group(function (): void {
        Route::get('/', [AssignmentController::class, 'show'])->name('show');
        Route::get('edit', [AssignmentController::class, 'edit'])->name('edit');
        Route::put('/', [AssignmentController::class, 'update'])->name('update');

        Route::put('submission', [SubmissionController::class, 'update'])->name('submission.update');
        Route::delete('submission', [SubmissionController::class, 'destroy'])->name('submission.destroy');

        Route::get('submissions', [QueueController::class, 'index'])->name('submissions.index');
        Route::get('submissions/download', [QueueController::class, 'download'])->name('submissions.download');
        Route::put('locks', [QueueController::class, 'lock'])->name('lock');
        Route::delete('locks', [QueueController::class, 'unlock'])->name('unlock');
        Route::post('returns', [QueueController::class, 'return'])->name('return');
        Route::put('grades', [QueueController::class, 'grade'])->name('grades');
        Route::post('releases', [QueueController::class, 'release'])->name('release');

        Route::get('extensions', [ExtensionController::class, 'index'])->name('extensions.index');
        Route::get('extensions/students', [ExtensionController::class, 'students'])->name('extensions.students');
        Route::put('extensions', [ExtensionController::class, 'store'])->name('extensions.store');
        Route::delete('extensions/{extension}', [ExtensionController::class, 'destroy'])->whereNumber('extension')->name('extensions.destroy');

        Route::get('submissions/{student}', [GradingController::class, 'show'])->name('submissions.show');
        Route::put('submissions/{student}', [GradingController::class, 'update'])->name('submissions.update');
    });

    Route::get('admin/late-rules', [LateRulesController::class, 'index'])->name('late-rules.index');

    Route::prefix('late-rules/{scope}/{id}')->name('late-rules.')->whereNumber('id')->group(function (): void {
        Route::get('/', [LateRulesController::class, 'edit'])->name('edit');
        Route::put('/', [LateRulesController::class, 'update'])->name('update');
        Route::delete('/', [LateRulesController::class, 'destroy'])->name('destroy');
    });
});
