<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * What the gradebook did with the mark of one student.
 */
final class GradebookMarkData extends Data
{
    public function __construct(
        public readonly int $userId,
        /** The mark that counts. Null without one. */
        public readonly ?string $points,
        /** Set when a teacher replaced the activity's mark. */
        public readonly ?string $overridePoints,
        public readonly ?string $overrideReason,
        public readonly bool $isExcluded,
        /** Held back from this student only. Don't show it to them. */
        public readonly bool $isWithheld,
    ) {}
}
