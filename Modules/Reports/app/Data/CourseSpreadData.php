<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

/**
 * How the students of one course did.
 */
final class CourseSpreadData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $title,
        public readonly int $students,
        /** Students with a mark. The rest is about them. */
        public readonly int $marked,
        public readonly float $average,
        public readonly float $median,
        /** Null for a course without a pass mark. */
        public readonly ?int $passed,
    ) {}
}
