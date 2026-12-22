<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Modules\Core\Enums\InterfaceStyle;
use Modules\Core\Enums\Theme;
use Spatie\LaravelData\Data;

final class AppearanceData extends Data
{
    public function __construct(
        public readonly InterfaceStyle $style,
        public readonly Theme $theme,
        public readonly ?string $updateUrl,
    ) {}
}
