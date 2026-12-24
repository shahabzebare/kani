<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * The gradebook column of an activity.
 */
final class GradeColumnData extends Data
{
    public function __construct(
        public readonly int $gradeItemId,
        public readonly int $contentItemId,
        public readonly int $courseId,
        public readonly int $categoryId,
        /** A decimal with 3 places, such as "20.000". */
        public readonly string $maxPoints,
        public readonly ?string $passPoints,
        /** A locked column keeps the marks it had. The activity may still change its own. */
        public readonly bool $isLocked,
        /** False while the teacher hides the column or its category. Don't show students the mark then. */
        public readonly bool $isShown,
    ) {}
}
