<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Questions\Http\Controllers\BankController;
use Modules\Questions\Http\Controllers\CategoryController;
use Modules\Questions\Http\Controllers\ImportController;
use Modules\Questions\Http\Controllers\ImportStepController;
use Modules\Questions\Http\Controllers\QuestionController;

Route::middleware('auth')->name('questions.')->group(function (): void {
    Route::prefix('courses/{course}')->whereNumber('course')->group(function (): void {
        Route::get('questions', [BankController::class, 'index'])->name('index');
        Route::get('questions/pick', [BankController::class, 'pick'])->name('pick');
        Route::put('questions/category', [BankController::class, 'move'])->name('move');
        Route::put('questions/status', [BankController::class, 'status'])->name('status');
        Route::delete('questions', [BankController::class, 'destroy'])->name('destroy');
        Route::get('questions/create', [QuestionController::class, 'create'])->name('create');
        Route::get('questions/import', [ImportController::class, 'create'])->name('imports.create');
        Route::post('question-imports', [ImportController::class, 'store'])->name('imports.store');
        Route::post('questions', [QuestionController::class, 'store'])->name('store');
        Route::post('question-categories', [CategoryController::class, 'store'])->name('categories.store');
    });

    Route::put('question-categories/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
    Route::delete('question-categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');

    Route::prefix('question-imports/{import}')->whereNumber('import')->name('imports.')->group(function (): void {
        Route::get('/', [ImportController::class, 'show'])->name('show');
        Route::delete('/', [ImportController::class, 'destroy'])->name('destroy');
        Route::get('report', [ImportController::class, 'report'])->name('report');
        Route::put('encoding', [ImportStepController::class, 'encoding'])->name('encoding');
        Route::put('items', [ImportStepController::class, 'items'])->name('items');
        Route::put('categories/{category}', [ImportStepController::class, 'category'])->whereNumber('category')->name('category');
        Route::post('confirm', [ImportStepController::class, 'confirm'])->name('confirm');
        Route::post('undo', [ImportStepController::class, 'undo'])->name('undo');
    });

    Route::prefix('questions/{question}')->whereNumber('question')->group(function (): void {
        Route::get('/', [QuestionController::class, 'show'])->name('show');
        Route::get('edit', [QuestionController::class, 'edit'])->name('edit');
        Route::put('/', [QuestionController::class, 'update'])->name('update');
        Route::post('duplicate', [QuestionController::class, 'duplicate'])->name('duplicate');
        Route::post('versions/{version}/try', [QuestionController::class, 'try'])->whereNumber('version')->name('try');
    });
});
