<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Quizzes\Http\Controllers\ExamController;

/*
 * Without the "web" middleware group: no session is read or written, and one that ran out can't lose an answer.
 */
Route::prefix('exam/attempts/{attempt}')->whereNumber('attempt')->name('exam.')->group(function (): void {
    Route::post('save', [ExamController::class, 'save'])->name('save');
    Route::post('submit', [ExamController::class, 'submit'])->name('submit');
});
