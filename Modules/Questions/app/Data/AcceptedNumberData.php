<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Spatie\LaravelData\Data;

final class AcceptedNumberData extends Data
{
    public function __construct(
        /** A decimal number, or "*" for any number. */
        public readonly string $value,
        /** How far off an answer may be, in both directions. */
        public readonly string $tolerance = '0',
        public readonly float $fraction = 1.0,
        public readonly ?string $feedback = null,
    ) {}
}
