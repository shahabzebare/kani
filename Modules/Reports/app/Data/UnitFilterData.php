<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Modules\Grades\Enums\TotalKind;
use Modules\Reports\Enums\QuietDays;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * What the reports over many courses cover. Each report uses only some of it.
 */
final class UnitFilterData extends Data
{
    public function __construct(
        /** Null for every unit that the reader may see. */
        public readonly ?int $unit = null,
        /** Null for the present term, 0 for courses without one. */
        public readonly ?int $term = null,
        public readonly TotalKind $total = TotalKind::SoFar,
        public readonly QuietDays $days = QuietDays::TwoWeeks,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
