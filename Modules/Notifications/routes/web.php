<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Modules\Notifications\Http\Controllers\Admin\DeliveryLogController;
use Modules\Notifications\Http\Controllers\Admin\RulesController;
use Modules\Notifications\Http\Controllers\AppManifestController;
use Modules\Notifications\Http\Controllers\InboxController;
use Modules\Notifications\Http\Controllers\PreferencesController;
use Modules\Notifications\Http\Controllers\PushDeviceController;
use Modules\Notifications\Http\Controllers\WhatsAppController;

Route::get('manifest.webmanifest', AppManifestController::class)->name('manifest');

// Other computers call these. They have no session, and each request proves by a signature where it comes from.
Route::withoutMiddleware('web')->group(function (): void {
    Route::post('webhooks/whatsapp', [WhatsAppController::class, 'receive'])->name('webhooks.whatsapp');
    Route::post('notifications/unsubscribe', [PreferencesController::class, 'unsubscribe'])->middleware('signed')->name('notifications.unsubscribe');
});

Route::middleware('auth')->group(function (): void {
    // The same address opened by a person.
    Route::get('notifications/unsubscribe', fn (): RedirectResponse => to_route('notifications.settings'));

    Route::prefix('notifications')->name('notifications.')->whereNumber(['notification', 'course', 'device'])->group(function (): void {
        Route::get('/', [InboxController::class, 'index'])->name('index');
        Route::get('unread', [InboxController::class, 'unread'])->name('unread');
        Route::put('read', [InboxController::class, 'readAll'])->name('read');
        Route::get('{notification}', [InboxController::class, 'open'])->name('open');

        Route::get('settings', [PreferencesController::class, 'show'])->name('settings');
        Route::put('preferences', [PreferencesController::class, 'update'])->name('preferences');
        Route::put('timing', [PreferencesController::class, 'timing'])->name('timing');
        Route::put('pause', [PreferencesController::class, 'pause'])->name('pause');
        Route::put('courses/{course}', [PreferencesController::class, 'mute'])->name('courses.update');
        Route::delete('courses/{course}', [PreferencesController::class, 'unmute'])->name('courses.destroy');

        Route::middleware('throttle:20,1')->group(function (): void {
            Route::post('devices', [PushDeviceController::class, 'store'])->name('devices.store');
            Route::post('devices/{device}/test', [PushDeviceController::class, 'test'])->name('devices.test');
            Route::post('whatsapp', [WhatsAppController::class, 'store'])->name('whatsapp.store');
        });
        Route::delete('devices/{device}', [PushDeviceController::class, 'destroy'])->name('devices.destroy');
        Route::delete('whatsapp', [WhatsAppController::class, 'destroy'])->name('whatsapp.destroy');
    });

    Route::prefix('admin/notifications')->name('admin.notifications.')->group(function (): void {
        Route::get('/', [RulesController::class, 'index'])->name('index');
        Route::put('rules', [RulesController::class, 'update'])->name('rules');
        Route::put('types', [RulesController::class, 'switch'])->name('types');
        Route::get('log', [DeliveryLogController::class, 'index'])->name('log');
        Route::post('log/{channel}/retry', [DeliveryLogController::class, 'retry'])->name('retry');
    });
});
