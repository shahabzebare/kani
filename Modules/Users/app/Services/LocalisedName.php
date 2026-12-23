<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Core\Enums\Locale;

/**
 * Picks one name from a set with one entry per language.
 */
final readonly class LocalisedName
{
    /**
     * The reader's language, then the common language in the same script, then whatever there is.
     *
     * @param  array<string, string>  $names
     */
    public function pick(array $names): string
    {
        $locale = Locale::from(app()->getLocale());
        $sameScript = $locale->direction() === 'rtl' ? Locale::Arabic : Locale::English;

        return $names[$locale->value] ?? $names[$sameScript->value] ?? array_first($names) ?? '';
    }
}
