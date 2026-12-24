<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Contracts\ShowsHome;

final readonly class HomeController
{
    public function __invoke(Request $request): Response
    {
        return $request->user() === null
            // The Users module has the sign-in page, and Core doesn't depend on it.
            ? Inertia::render('Welcome', ['signInUrl' => Route::has('login') ? route('login') : null])
            : resolve(ShowsHome::class)->show($request);
    }
}
