<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\KeepsInterfacePreferences;
use Modules\Core\Data\InterfacePreferencesData;
use Modules\Core\Enums\InterfaceStyle;
use Modules\Core\Enums\Theme;
use Modules\Users\Models\User;

final readonly class AccountPreferences implements KeepsInterfacePreferences
{
    public function preferencesFor(Request $request): InterfacePreferencesData
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return new InterfacePreferencesData;
        }

        $theme = $user->preferences['theme'] ?? null;
        $style = $user->preferences['style'] ?? null;

        return new InterfacePreferencesData(
            locale: $user->locale,
            theme: is_string($theme) ? Theme::tryFrom($theme) : null,
            style: is_string($style) ? InterfaceStyle::tryFrom($style) : null,
        );
    }

    public function keep(Request $request, InterfacePreferencesData $preferences): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user->update([
                'locale' => $preferences->locale ?? $user->locale,
                'preferences' => [
                    ...$user->preferences,
                    ...array_filter(['theme' => $preferences->theme?->value, 'style' => $preferences->style?->value]),
                ],
            ]);
        }
    }
}
