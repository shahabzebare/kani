<?php

declare(strict_types=1);

namespace Modules\Core\Actions;

use Illuminate\Http\Request;
use Modules\Core\Enums\Locale;

/**
 * Picks the language of a request: the person's choice, then the browser's languages, then the site default.
 */
final readonly class ResolveLocale
{
    public function __construct(private ReadInterfacePreferences $readPreferences) {}

    public function handle(Request $request): Locale
    {
        $chosen = $this->readPreferences->handle($request)->locale;

        if ($chosen instanceof Locale) {
            return $chosen;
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
