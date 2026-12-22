<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Http\Request;
use Modules\Core\Data\AppearanceData;
use Modules\Core\Enums\InterfaceStyle;
use Modules\Core\Enums\Theme;

final readonly class ResolveAppearance
{
    public function handle(Request $request): AppearanceData
    {
        $style = $request->cookie(SaveInterfacePreferences::STYLE_COOKIE);
        $theme = $request->cookie(SaveInterfacePreferences::THEME_COOKIE);

        return new AppearanceData(
            style: (is_string($style) ? InterfaceStyle::tryFrom($style) : null) ?? InterfaceStyle::Classic,
            theme: (is_string($theme) ? Theme::tryFrom($theme) : null) ?? Theme::System,
            updateUrl: route('preferences.update'),
        );
    }
}
