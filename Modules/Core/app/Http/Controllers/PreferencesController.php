<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Actions\SaveInterfacePreferences;
use Modules\Core\Data\InterfacePreferencesData;

final readonly class PreferencesController
{
    public function update(Request $request, InterfacePreferencesData $preferences, SaveInterfacePreferences $savePreferences): RedirectResponse
    {
        $savePreferences->handle($request, $preferences);

        return back();
    }
}
