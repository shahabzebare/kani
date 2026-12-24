<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Modules\Core\Actions\ResolveLocale;

/**
 * Shows "no access" and "not found" inside the app, with its navigation. Other errors get the plain pages in
 * resources/views/errors, which work without a session or a database.
 */
final readonly class ShowErrorPage
{
    public function __construct(private ResolveLocale $resolveLocale) {}

    public function __invoke(ExceptionResponse $error): ?ExceptionResponse
    {
        $request = $error->request;

        if (! in_array($error->statusCode(), [403, 404], true) || ! $this->isPage($request)) {
            return null;
        }

        // The error can come before the middleware that sets the language, when the address names nothing.
        app()->setLocale($this->resolveLocale->handle($request)->value);

        return $error->render('Error', ['status' => $error->statusCode()])->withSharedData();
    }

    private function isPage(Request $request): bool
    {
        return $request->hasSession() && ! $request->expectsJson();
    }
}
