<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

final class SpreadData extends Data
{
    public function __construct(
        public readonly int $students,
        public readonly int $marked,
        /** Percentages. Null while nobody has a mark. */
        public readonly ?float $average,
        public readonly ?float $median,
        public readonly ?float $lowest,
        public readonly ?float $highest,
        /** Null without a pass mark. */
        public readonly ?int $passed,
    ) {}
}
