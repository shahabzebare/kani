<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Contracts\Cookie\QueueingFactory;
use Modules\Core\Data\InterfacePreferencesData;

/**
 * Remembers the preferences in cookies, so they work before sign-in and cost no query.
 */
final readonly class SaveInterfacePreferences
{
    public const string LOCALE_COOKIE = 'kani_locale';

    public const string THEME_COOKIE = 'kani_theme';

    public const string STYLE_COOKIE = 'kani_style';

    public function __construct(private QueueingFactory $cookies) {}

    public function handle(InterfacePreferencesData $preferences): void
    {
        $values = [
            self::LOCALE_COOKIE => $preferences->locale?->value,
            self::THEME_COOKIE => $preferences->theme?->value,
            self::STYLE_COOKIE => $preferences->style?->value,
        ];

        foreach ($values as $name => $value) {
            if ($value !== null) {
                $this->cookies->queue($this->cookies->forever($name, $value));
            }
        }
    }
}
