<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Communication\Http\Controllers\AnnouncementController;
use Modules\Communication\Http\Controllers\BoardController;
use Modules\Communication\Http\Controllers\CourseAnnouncementController;
use Modules\Communication\Http\Controllers\PostController;
use Modules\Communication\Http\Controllers\ThreadController;

Route::middleware('auth')->group(function (): void {
    Route::prefix('courses/{course}')->name('courses.')->whereNumber('course')->group(function (): void {
        Route::get('announcements', [CourseAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('announcements/create', [CourseAnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('announcements', [CourseAnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('discussions', [BoardController::class, 'index'])->name('discussions.index');
    });

    Route::prefix('announcements')->name('announcements.')->whereNumber('announcement')->group(function (): void {
        Route::get('/', [AnnouncementController::class, 'index'])->name('index');
        Route::get('create', [AnnouncementController::class, 'create'])->name('create');
        Route::post('/', [AnnouncementController::class, 'store'])->name('store');
        Route::get('{announcement}', [AnnouncementController::class, 'show'])->name('show');
        Route::get('{announcement}/edit', [AnnouncementController::class, 'edit'])->name('edit');
        Route::put('{announcement}', [AnnouncementController::class, 'update'])->name('update');
        Route::delete('{announcement}', [AnnouncementController::class, 'destroy'])->name('destroy');
    });

    Route::get('sections/{section}/discussions/create', [BoardController::class, 'create'])->whereNumber('section')->name('discussions.create');
    Route::post('sections/{section}/discussions', [BoardController::class, 'store'])->whereNumber('section')->name('discussions.store');

    Route::prefix('discussions/{item}')->whereNumber('item')->group(function (): void {
        Route::get('/', [BoardController::class, 'show'])->name('discussions.show');
        Route::get('edit', [BoardController::class, 'edit'])->name('discussions.edit');
        Route::put('/', [BoardController::class, 'update'])->name('discussions.update');
        Route::put('read', [BoardController::class, 'read'])->name('discussions.read');
        Route::get('topics/create', [ThreadController::class, 'create'])->name('threads.create');
        // Nobody writes twenty posts in a minute by hand.
        Route::post('topics', [ThreadController::class, 'store'])->middleware('throttle:20,1')->name('threads.store');
    });

    Route::prefix('topics/{thread}')->name('threads.')->whereNumber('thread')->group(function (): void {
        Route::get('/', [ThreadController::class, 'show'])->name('show');
        Route::put('pin', [ThreadController::class, 'pin'])->name('pin');
        Route::put('lock', [ThreadController::class, 'lock'])->name('lock');
        Route::put('follow', [ThreadController::class, 'follow'])->name('follow');
        Route::post('posts', [PostController::class, 'store'])->middleware('throttle:20,1')->name('posts.store');
    });

    Route::put('posts/{post}', [PostController::class, 'update'])->whereNumber('post')->name('posts.update');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');
});
