<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a page that asks to try again in a minute. That is no failure, so it isn't logged.
 */
final class ReportsBusy extends RuntimeException
{
    public function report(): bool
    {
        return true;
    }

    public function render(Request $request): Response
    {
        $response = Inertia::render('Reports::Busy')->toResponse($request);
        $response->setStatusCode(Response::HTTP_SERVICE_UNAVAILABLE);
        $response->headers->set('Retry-After', '30');

        return $response;
    }
}
