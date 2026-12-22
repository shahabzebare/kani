<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Illuminate\Http\Request;
use Modules\Core\Data\NavigationData;

/**
 * Adds a module's entries to the site navigation.
 *
 * Tag the implementation with this interface's name in the module's service provider. Return translated labels, and
 * only the entries this user is allowed to open. Sections with the same key are merged.
 */
interface ProvidesNavigation
{
    public function navigation(Request $request): NavigationData;
}
