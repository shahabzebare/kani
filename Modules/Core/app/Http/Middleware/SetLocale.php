<?php

declare(strict_types=1);

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Actions\ResolveLocale;
use Symfony\Component\HttpFoundation\Response;

final readonly class SetLocale
{
    public function __construct(private ResolveLocale $resolveLocale) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolveLocale->handle($request)->value);

        return $next($request);
    }
}
