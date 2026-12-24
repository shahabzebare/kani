<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

/**
 * How many students each filter of the grading queue shows.
 */
final class QueueCountsData extends Data
{
    public function __construct(
        public readonly int $all,
        public readonly int $needsGrading,
        public readonly int $late,
        public readonly int $graded,
        /** Graded, and the student can't see it yet. */
        public readonly int $notReleased,
        public readonly int $notSubmitted,
    ) {}
}
