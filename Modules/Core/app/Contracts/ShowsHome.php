<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The page a signed-in person gets at "/". Bind one implementation in a module's service provider.
 */
interface ShowsHome
{
    public function show(Request $request): Response;
}
