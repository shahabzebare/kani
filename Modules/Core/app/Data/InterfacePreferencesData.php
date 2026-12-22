<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Modules\Core\Enums\InterfaceStyle;
use Modules\Core\Enums\Locale;
use Modules\Core\Enums\Theme;
use Spatie\LaravelData\Data;

/**
 * A change to the interface preferences. Null means "leave this one as it is".
 */
final class InterfacePreferencesData extends Data
{
    public function __construct(
        public readonly ?Locale $locale = null,
        public readonly ?Theme $theme = null,
        public readonly ?InterfaceStyle $style = null,
    ) {}
}
