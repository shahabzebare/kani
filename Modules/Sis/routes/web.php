<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Sis\Http\Controllers\ConnectionController;
use Modules\Sis\Http\Controllers\ProblemController;
use Modules\Sis\Http\Controllers\SyncController;
use Modules\Sis\Http\Controllers\UploadController;

Route::middleware('auth')->prefix('admin/student-system')->name('sis.')->group(function (): void {
    Route::get('/', [SyncController::class, 'index'])->name('index');
    Route::post('runs', [SyncController::class, 'store'])->name('runs.store');
    Route::put('paused', [SyncController::class, 'pause'])->name('pause');
    Route::get('runs/{run}', [SyncController::class, 'show'])->whereNumber('run')->name('runs.show');
    Route::post('runs/{run}/removals', [SyncController::class, 'approve'])->whereNumber('run')->name('removals.approve');
    Route::delete('runs/{run}/removals', [SyncController::class, 'discard'])->whereNumber('run')->name('removals.discard');

    Route::get('problems', [ProblemController::class, 'index'])->name('problems.index');
    Route::put('problems/{problem}', [ProblemController::class, 'update'])->whereNumber('problem')->name('problems.update');

    Route::get('connection', [ConnectionController::class, 'edit'])->name('connection.edit');
    Route::put('connection', [ConnectionController::class, 'update'])->name('connection.update');
    Route::put('options', [ConnectionController::class, 'options'])->name('options.update');
});

Route::middleware('auth')->prefix('admin/user-uploads')->name('sis.uploads.')->controller(UploadController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('template', 'template')->name('template');
    Route::get('{upload}', 'show')->whereNumber('upload')->name('show');
    Route::delete('{upload}', 'destroy')->whereNumber('upload')->name('destroy');
    Route::put('{upload}/encoding', 'encoding')->whereNumber('upload')->name('encoding');
    Route::put('{upload}/columns', 'columns')->whereNumber('upload')->name('columns');
    Route::post('{upload}/confirm', 'confirm')->whereNumber('upload')->name('confirm');
    Route::get('{upload}/problems', 'problems')->whereNumber('upload')->name('problems');
});
