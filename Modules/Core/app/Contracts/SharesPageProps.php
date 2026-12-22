<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Illuminate\Http\Request;

/**
 * Adds props to every page.
 *
 * Tag the implementation with this interface's name in the module's service provider. This runs on every request, so
 * return cheap values, or closures for anything that needs a query.
 */
interface SharesPageProps
{
    /**
     * @return array<string, mixed>
     */
    public function pageProps(Request $request): array;
}
