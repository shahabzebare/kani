<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Quizzes\Http\Controllers\AttemptController;
use Modules\Quizzes\Http\Controllers\ExtensionController;
use Modules\Quizzes\Http\Controllers\GradingController;
use Modules\Quizzes\Http\Controllers\LayoutController;
use Modules\Quizzes\Http\Controllers\QuizController;
use Modules\Quizzes\Http\Controllers\ResultController;

Route::middleware('auth')->group(function (): void {
    Route::prefix('sections/{section}/quizzes')->whereNumber('section')->name('quizzes.')->group(function (): void {
        Route::get('create', [QuizController::class, 'create'])->name('create');
        Route::post('/', [QuizController::class, 'store'])->name('store');
    });

    Route::prefix('quizzes/{quiz}')->whereNumber('quiz')->name('quizzes.')->group(function (): void {
        Route::get('/', [QuizController::class, 'show'])->name('show');
        Route::get('edit', [QuizController::class, 'edit'])->name('edit');
        Route::put('/', [QuizController::class, 'update'])->name('update');
        Route::get('questions', [LayoutController::class, 'edit'])->name('questions');
        Route::put('questions', [LayoutController::class, 'update'])->name('arrange');
        Route::get('results', [ResultController::class, 'index'])->name('results');
        Route::get('extensions', [ExtensionController::class, 'index'])->name('extensions.index');
        Route::get('extensions/students', [ExtensionController::class, 'students'])->name('extensions.students');
        Route::put('extensions', [ExtensionController::class, 'store'])->name('extensions.store');
        Route::delete('extensions/{extension}', [ExtensionController::class, 'destroy'])->whereNumber('extension')->name('extensions.destroy');
        Route::get('grading', GradingController::class)->name('grading');
        Route::post('attempts', [AttemptController::class, 'store'])->name('start');
        Route::post('preview', [AttemptController::class, 'preview'])->name('preview');
    });

    Route::prefix('attempts/{attempt}')->whereNumber('attempt')->name('attempts.')->group(function (): void {
        Route::get('/', [AttemptController::class, 'show'])->name('show');
        Route::get('review', [ResultController::class, 'show'])->name('review');
        Route::post('submit', [ResultController::class, 'submit'])->name('submit');
        Route::put('questions/{position}/mark', [ResultController::class, 'mark'])->whereNumber('position')->name('mark');
    });

    Route::put('late-answers/{late}', [ResultController::class, 'decide'])->whereNumber('late')->name('late-answers.decide');
});
