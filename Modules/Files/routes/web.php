<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Files\Http\Controllers\FileController;

Route::middleware('auth')->group(function (): void {
    Route::post('files', [FileController::class, 'store'])->middleware('throttle:uploads')->name('files.store');
    Route::get('files/{file}', [FileController::class, 'show'])->whereUuid('file')->name('files.show');
});
