<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * All grades of one student in one course.
 */
final class ReportData extends Data
{
    /**
     * @param  list<ReportSectionData>  $sections
     */
    public function __construct(
        public readonly string $maxPoints,
        public readonly int $displayDecimals,
        public readonly bool $isUpdating,
        /** Without what is still empty. */
        public readonly ?string $running,
        /** With everything empty as 0. Null while something is hidden from the student. */
        public readonly ?string $final,
        /** The next three only once every mark is in. */
        public readonly ?string $official,
        public readonly ?string $letter,
        public readonly ?bool $isPass,
        public readonly int $counted,
        public readonly int $total,
        public readonly array $sections,
    ) {}
}
