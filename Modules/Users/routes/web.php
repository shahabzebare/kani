<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Users\Http\Controllers\ActivationCodeController;
use Modules\Users\Http\Controllers\Admin\AccountAccessController;
use Modules\Users\Http\Controllers\Admin\AccountController;
use Modules\Users\Http\Controllers\Admin\AccountStatusController;
use Modules\Users\Http\Controllers\Admin\ActivationController;
use Modules\Users\Http\Controllers\Admin\OrgUnitController;
use Modules\Users\Http\Controllers\Admin\StaffRoleController;
use Modules\Users\Http\Controllers\OwnEmailController;
use Modules\Users\Http\Controllers\OwnPasswordController;
use Modules\Users\Http\Controllers\PasswordRecoveryController;
use Modules\Users\Http\Controllers\ProfileController;
use Modules\Users\Http\Controllers\SettingsController;
use Modules\Users\Http\Controllers\SignInController;

// Anything else in these places is a page that doesn't exist, not an error.
Route::patterns(['user' => '[0-9]{1,18}', 'assignment' => '[0-9]{1,18}', 'unit' => '[0-9]{1,18}', 'activation' => '[0-9]{1,18}', 'sheet' => '[0-9]{1,18}']);

Route::middleware('guest')->group(function (): void {
    Route::get('login', [SignInController::class, 'create'])->name('login');
    Route::post('login', [SignInController::class, 'store'])->name('login.store');
    Route::get('forgot-password', [PasswordRecoveryController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordRecoveryController::class, 'store'])->name('password.email');
    Route::get('activate', [ActivationCodeController::class, 'create'])->name('activate');
    Route::post('activate', [ActivationCodeController::class, 'store'])->name('activate.store');
});

// Links from emails. They also work for somebody who is still signed in.
Route::get('set-password/{token}', [PasswordRecoveryController::class, 'edit'])->name('password.set');
Route::post('set-password/{token}', [PasswordRecoveryController::class, 'update'])->name('password.set.store');
Route::get('confirm-email/{token}', [OwnEmailController::class, 'edit'])->name('email.confirm');
Route::post('confirm-email/{token}', [OwnEmailController::class, 'update'])->name('email.confirm.store');

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [SignInController::class, 'destroy'])->name('logout');
    Route::get('change-password', [OwnPasswordController::class, 'edit'])->name('password.change');
    Route::put('change-password', [OwnPasswordController::class, 'update'])->name('password.update');

    Route::get('profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profile/email', [OwnEmailController::class, 'store'])->name('profile.email');

    Route::get('settings', [SettingsController::class, 'show'])->name('settings');
    Route::delete('settings/sessions', [SettingsController::class, 'endOtherSessions'])->name('sessions.destroy-others');
    Route::delete('settings/sessions/{hash}', [SettingsController::class, 'endSession'])->where('hash', '[0-9a-f]{64}')->name('sessions.destroy');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('users', AccountController::class);
        Route::controller(AccountStatusController::class)->prefix('users/{user}')->name('users.')->group(function (): void {
            Route::post('suspend', 'suspend')->name('suspend');
            Route::post('restore', 'restore')->name('restore');
            Route::post('archive', 'archive')->name('archive');
            Route::post('anonymise', 'anonymise')->name('anonymise');
            Route::post('unlock', 'unlock')->name('unlock');
            Route::post('take-over', 'takeOver')->name('take-over');
            Route::post('temporary-password', 'temporaryPassword')->name('temporary-password');
            Route::post('password-link', 'passwordLink')->name('password-link');
        });
        Route::get('users/{user}/access', AccountAccessController::class)->name('users.access');

        Route::resource('activations', ActivationController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('activations/{activation}/links', [ActivationController::class, 'sendLinks'])->name('activations.links');
        Route::post('activations/sheets/{sheet}/print', [ActivationController::class, 'print'])->name('activations.print');

        Route::get('roles', [StaffRoleController::class, 'index'])->name('roles.index');
        Route::post('users/{user}/roles', [StaffRoleController::class, 'store'])->name('roles.store');
        Route::delete('roles/{assignment}', [StaffRoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('units', [OrgUnitController::class, 'index'])->name('units.index');
        Route::post('units', [OrgUnitController::class, 'store'])->name('units.store');
        Route::put('units/{unit}', [OrgUnitController::class, 'update'])->name('units.update');
        Route::post('units/{unit}/archive', [OrgUnitController::class, 'archive'])->name('units.archive');
        Route::post('units/{unit}/restore', [OrgUnitController::class, 'restore'])->name('units.restore');
    });
});
