<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class UnitData extends Data
{
    public function __construct(
        public readonly string $unit,
        /** How many of this unit make one of the first unit: 100 for cm when the first is m. */
        public readonly string $multiplier = '1',
    ) {}
}
