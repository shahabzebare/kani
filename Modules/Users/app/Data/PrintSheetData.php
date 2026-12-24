<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

final class PrintSheetData extends Data
{
    public function __construct(
        /** How often the sheet had been printed when the person looked at it. */
        public readonly int $prints,
    ) {}
}
