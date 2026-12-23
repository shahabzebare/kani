<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Http\Request;
use Modules\Core\Data\AppearanceData;
use Modules\Core\Enums\InterfaceStyle;
use Modules\Core\Enums\Theme;

final readonly class ResolveAppearance
{
    public function __construct(private ReadInterfacePreferences $readPreferences) {}

    public function handle(Request $request): AppearanceData
    {
        $preferences = $this->readPreferences->handle($request);

        return new AppearanceData(
            style: $preferences->style ?? InterfaceStyle::Classic,
            theme: $preferences->theme ?? Theme::System,
            updateUrl: route('preferences.update'),
        );
    }
}
