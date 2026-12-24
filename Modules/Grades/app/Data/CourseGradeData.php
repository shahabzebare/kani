<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * One course on the page "Grades".
 */
final class CourseGradeData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $title,
        public readonly string $url,
        public readonly bool $isArchived,
        /** Whether the reader is a student there. The rest is only for students. */
        public readonly bool $isStudent,
        public readonly ?string $running = null,
        public readonly int $counted = 0,
        public readonly int $total = 0,
    ) {}
}
