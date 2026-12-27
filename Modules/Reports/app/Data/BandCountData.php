<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

final class BandCountData extends Data
{
    public function __construct(
        public readonly string $label,
        /** The percentage it starts at. */
        public readonly string $from,
        public readonly int $count,
    ) {}
}
