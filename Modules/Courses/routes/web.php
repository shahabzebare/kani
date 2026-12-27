<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Courses\Http\Controllers\AllCoursesController;
use Modules\Courses\Http\Controllers\CourseController;
use Modules\Courses\Http\Controllers\FileItemController;
use Modules\Courses\Http\Controllers\GroupController;
use Modules\Courses\Http\Controllers\ItemController;
use Modules\Courses\Http\Controllers\LinkItemController;
use Modules\Courses\Http\Controllers\MemberController;
use Modules\Courses\Http\Controllers\MyCoursesController;
use Modules\Courses\Http\Controllers\PageItemController;
use Modules\Courses\Http\Controllers\RecycleBinController;
use Modules\Courses\Http\Controllers\SectionController;
use Modules\Courses\Http\Controllers\TermController;
use Modules\Courses\Http\Controllers\VideoItemController;

Route::middleware('auth')->group(function (): void {
    Route::get('courses', MyCoursesController::class)->name('courses.index');
    Route::get('courses/create', [CourseController::class, 'create'])->name('courses.create');
    Route::get('courses/teachers', [CourseController::class, 'teachers'])->name('courses.teachers');
    Route::post('courses', [CourseController::class, 'store'])->name('courses.store');

    Route::prefix('courses/{course}')->name('courses.')->whereNumber('course')->group(function (): void {
        Route::get('/', [CourseController::class, 'show'])->name('show');
        Route::get('settings', [CourseController::class, 'edit'])->name('edit');
        Route::put('/', [CourseController::class, 'update'])->name('update');
        Route::put('archived', [CourseController::class, 'archive'])->name('archive');
        Route::delete('/', [CourseController::class, 'destroy'])->name('destroy');
        Route::post('restore', [CourseController::class, 'restore'])->name('restore');
        Route::get('bin', RecycleBinController::class)->name('bin');
        Route::post('sections', [SectionController::class, 'store'])->name('sections.store');
        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::get('members/candidates', [MemberController::class, 'candidates'])->name('members.candidates');
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
        Route::post('groups', [GroupController::class, 'store'])->name('groups.store');
    });

    Route::prefix('groups/{group}')->name('courses.groups.')->whereNumber(['group', 'member'])->group(function (): void {
        Route::put('/', [GroupController::class, 'update'])->name('update');
        Route::delete('/', [GroupController::class, 'destroy'])->name('destroy');
        Route::post('members', [GroupController::class, 'add'])->name('add');
        Route::put('members/{member}', [GroupController::class, 'move'])->name('move');
        Route::delete('members/{member}', [GroupController::class, 'remove'])->name('remove');
    });

    Route::prefix('members/{member}')->name('members.')->whereNumber('member')->group(function (): void {
        Route::put('/', [MemberController::class, 'update'])->name('update');
        Route::delete('/', [MemberController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('sections/{section}')->name('sections.')->whereNumber('section')->group(function (): void {
        Route::put('/', [SectionController::class, 'update'])->name('update');
        Route::put('visible', [SectionController::class, 'show'])->name('visible');
        Route::put('highlighted', [SectionController::class, 'highlight'])->name('highlight');
        Route::put('position', [SectionController::class, 'move'])->name('move');
        Route::delete('/', [SectionController::class, 'destroy'])->name('destroy');
        Route::post('restore', [SectionController::class, 'restore'])->name('restore');
        Route::delete('forever', [SectionController::class, 'purge'])->name('purge');
        Route::get('add/{type}', [ItemController::class, 'create'])->name('add');
    });

    Route::prefix('content/{item}')->name('content.')->whereNumber('item')->group(function (): void {
        Route::put('visible', [ItemController::class, 'show'])->name('visible');
        Route::put('position', [ItemController::class, 'move'])->name('move');
        Route::post('duplicate', [ItemController::class, 'duplicate'])->name('duplicate');
        Route::delete('/', [ItemController::class, 'destroy'])->name('destroy');
        Route::post('restore', [ItemController::class, 'restore'])->name('restore');
        Route::delete('forever', [ItemController::class, 'purge'])->name('purge');
    });

    // The four built-in types. Another module has the same five routes for its own.
    foreach ([
        'pages' => PageItemController::class,
        'files' => FileItemController::class,
        'links' => LinkItemController::class,
        'videos' => VideoItemController::class,
    ] as $kind => $controller) {
        Route::name("content.{$kind}.")->group(function () use ($kind, $controller): void {
            Route::get("sections/{section}/{$kind}/create", [$controller, 'create'])->whereNumber('section')->name('create');
            Route::post("sections/{section}/{$kind}", [$controller, 'store'])->whereNumber('section')->name('store');
            Route::get("content/{$kind}/{item}", [$controller, 'show'])->whereNumber('item')->name('show');
            Route::get("content/{$kind}/{item}/edit", [$controller, 'edit'])->whereNumber('item')->name('edit');
            Route::put("content/{$kind}/{item}", [$controller, 'update'])->whereNumber('item')->name('update');
        });
    }

    Route::prefix('admin')->group(function (): void {
        Route::get('courses', AllCoursesController::class)->name('courses.all');
        Route::get('terms', [TermController::class, 'index'])->name('terms.index');
        Route::post('terms', [TermController::class, 'store'])->name('terms.store');
        Route::put('terms/{term}', [TermController::class, 'update'])->whereNumber('term')->name('terms.update');
        Route::delete('terms/{term}', [TermController::class, 'destroy'])->whereNumber('term')->name('terms.destroy');
    });
});
