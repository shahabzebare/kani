<?php

declare(strict_types=1);

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps pages out of the browser's stores. Otherwise the back button or a reopened tab could show the next person on a
 * shared computer what the last one saw, or a student an exam as it was before.
 */
final readonly class KeepOutOfCaches
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->isPage($response)) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /**
     * An uploaded HTML file is not a page. Files have their own rules, so that their bytes travel only once.
     */
    private function isPage(Response $response): bool
    {
        $isHtml = str_starts_with($response->headers->get('Content-Type') ?? '', 'text/html');

        return $response->headers->has(Header::INERTIA) || ($isHtml && ! $response->headers->has('Content-Disposition'));
    }
}
