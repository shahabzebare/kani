<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use BcMath\Number;

/**
 * One student's mark in one column, ready for the calculation.
 */
final readonly class CountedMark
{
    public function __construct(
        /** The part of the maximum that was reached. Null while the column is empty. */
        public ?Number $fraction,
        public bool $isExcluded,
        public bool $isWithheld,
        /** Whether the activity has shown its mark. Always true for a mark given in the gradebook. */
        public bool $isReleased,
    ) {}
}
