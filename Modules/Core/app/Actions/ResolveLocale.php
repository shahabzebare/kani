<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Http\Request;
use Modules\Core\Enums\Locale;

/**
 * Picks the language of a request: the visitor's choice, then the browser's languages, then the site default.
 */
final readonly class ResolveLocale
{
    public function handle(Request $request): Locale
    {
        $chosen = $request->cookie(SaveInterfacePreferences::LOCALE_COOKIE);
        $locale = is_string($chosen) ? Locale::tryFrom($chosen) : null;

        if ($locale instanceof Locale) {
            return $locale;
        }

        foreach ($request->getLanguages() as $tag) {
            $locale = Locale::fromLanguageTag($tag);

            if ($locale instanceof Locale) {
                return $locale;
            }
        }

        return Locale::from(config()->string('app.locale'));
    }
}
