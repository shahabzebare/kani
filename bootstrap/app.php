<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Core\Http\Middleware\HandleInertiaRequests;
use Modules\Core\Http\Middleware\KeepOutOfCaches;
use Modules\Core\Http\Middleware\SetLocale;
use Modules\Users\Http\Middleware\GuardAccount;
use Nwidart\Modules\Facades\Module;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Every enabled module's routes/web.php, in the "web" middleware group.
            foreach (Module::allEnabled() as $module) {
                $routes = $module->getExtraPath('routes/web.php');

                if (is_file($routes)) {
                    Route::middleware('web')->group($routes);
                }
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Spaces around a password belong to it.
        $middleware->trimStrings(except: ['password', 'passwordAgain', 'currentPassword']);
        $middleware->web(append: [
            KeepOutOfCaches::class,
            SetLocale::class,
            GuardAccount::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A form with an error keeps its input in the session, but not these. Laravel itself leaves out "password".
        $exceptions->dontFlash(['passwordAgain', 'currentPassword', 'code']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
