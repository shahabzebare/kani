<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Http\Request;
use Modules\Core\Contracts\KeepsInterfacePreferences;
use Modules\Core\Data\InterfacePreferencesData;
use Modules\Core\Enums\InterfaceStyle;
use Modules\Core\Enums\Locale;
use Modules\Core\Enums\Theme;

/**
 * What the person chose: on their account when signed in, then on this device.
 */
final readonly class ReadInterfacePreferences
{
    /**
     * @param  iterable<KeepsInterfacePreferences>  $keepers
     */
    public function __construct(#[Tag(KeepsInterfacePreferences::class)] private iterable $keepers) {}

    public function handle(Request $request): InterfacePreferencesData
    {
        $locale = null;
        $theme = null;
        $style = null;

        foreach ($this->keepers as $keeper) {
            $kept = $keeper->preferencesFor($request);
            $locale ??= $kept->locale;
            $theme ??= $kept->theme;
            $style ??= $kept->style;
        }

        return new InterfacePreferencesData(
            locale: $locale ?? Locale::tryFrom($this->cookie($request, SaveInterfacePreferences::LOCALE_COOKIE)),
            theme: $theme ?? Theme::tryFrom($this->cookie($request, SaveInterfacePreferences::THEME_COOKIE)),
            style: $style ?? InterfaceStyle::tryFrom($this->cookie($request, SaveInterfacePreferences::STYLE_COOKIE)),
        );
    }

    private function cookie(Request $request, string $name): string
    {
        $value = $request->cookie($name);

        return is_string($value) ? $value : '';
    }
}
