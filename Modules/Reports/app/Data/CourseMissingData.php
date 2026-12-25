<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

/**
 * The work of one course whose date has passed.
 */
final class CourseMissingData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $title,
        public readonly int $students,
        public readonly int $activities,
        /** Every student times every activity, without those who are excused. */
        public readonly int $expected,
        public readonly int $missing,
        /** Students who miss at least one. */
        public readonly int $behind,
    ) {}
}
