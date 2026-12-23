<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

use Illuminate\Http\Request;
use Modules\Core\Data\InterfacePreferencesData;

/**
 * Remembers a signed-in person's interface preferences on every device. For visitors, cookies do it.
 *
 * Tag the implementation with this interface's name in the module's service provider. Reading runs on every request,
 * so it must not cost a query of its own.
 */
interface KeepsInterfacePreferences
{
    /**
     * Null entries mean "no choice made", also for a visitor who is not signed in.
     */
    public function preferencesFor(Request $request): InterfacePreferencesData;

    public function keep(Request $request, InterfacePreferencesData $preferences): void;
}
