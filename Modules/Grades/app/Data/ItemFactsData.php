<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * What only a column has.
 */
final class ItemFactsData extends Data
{
    public function __construct(
        public readonly string $maxPoints,
        public readonly ?string $passPoints,
        public readonly ?string $code,
        /** False for the column of an activity. */
        public readonly bool $isManual,
        public readonly bool $isExtraCredit,
        public readonly bool $countsTowardsTotal,
        public readonly bool $isLocked,
        /** Ready for a date and time field. */
        public readonly ?string $lockAt,
    ) {}
}
