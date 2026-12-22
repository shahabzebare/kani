<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Modules\Core\Actions\SaveInterfacePreferences;
use Modules\Core\Data\InterfacePreferencesData;

final readonly class PreferencesController
{
    public function update(InterfacePreferencesData $preferences, SaveInterfacePreferences $savePreferences): RedirectResponse
    {
        $savePreferences->handle($preferences);

        return back();
    }
}
