<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Http\Request;
use Modules\Core\Contracts\KeepsInterfacePreferences;
use Modules\Core\Data\InterfacePreferencesData;

/**
 * Remembers the preferences in cookies, so they work before sign-in, and on the account of a signed-in person.
 */
final readonly class SaveInterfacePreferences
{
    public const string LOCALE_COOKIE = 'kani_locale';

    public const string THEME_COOKIE = 'kani_theme';

    public const string STYLE_COOKIE = 'kani_style';

    /**
     * @param  iterable<KeepsInterfacePreferences>  $keepers
     */
    public function __construct(
        private QueueingFactory $cookies,
        #[Tag(KeepsInterfacePreferences::class)] private iterable $keepers,
    ) {}

    public function handle(Request $request, InterfacePreferencesData $preferences): void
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

        foreach ($this->keepers as $keeper) {
            $keeper->keep($request, $preferences);
        }
    }
}
