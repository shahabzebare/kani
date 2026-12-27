<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Carbon\CarbonImmutable;
use Modules\Assignments\Enums\GradingStatus;
use Spatie\LaravelData\Data;

/**
 * One student in the grading queue.
 */
final class QueueRowData extends Data
{
    public function __construct(
        public readonly int $studentId,
        public readonly string $name,
        public readonly string $initials,
        /** Null for people who may not see who is who. */
        public readonly ?string $studentNumber,
        public readonly GradingStatus $status,
        public readonly ?CarbonImmutable $submittedAt,
        public readonly int $lateBySeconds,
        /** The student's own due date, for somebody with more time. */
        public readonly ?CarbonImmutable $extendedUntil,
        /** Handed in again after it was graded. */
        public readonly bool $isResubmitted,
        public readonly int $fileCount,
        public readonly ?float $points,
        public readonly ?float $finalPoints,
        /** Goes back with a changed grade. 0 when there is no grade. */
        public readonly int $gradeVersion,
        public readonly bool $isReleased,
        /** The teacher stopped this student from changing the work. */
        public readonly bool $isLocked,
        public readonly string $url,
    ) {}
}
