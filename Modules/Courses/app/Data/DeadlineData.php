<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Modules\Courses\Enums\DeadlineMoment;
use Modules\Courses\Enums\DeadlineStatus;
use Spatie\LaravelData\Data;

/**
 * One date of an activity, for the student who has to act or for the teacher who expects the work.
 */
final class DeadlineData extends Data
{
    public function __construct(
        /** The type of the activity: "assignment". */
        public readonly string $type,
        public readonly int $id,
        public readonly int $courseId,
        public readonly string $title,
        public readonly string $url,
        public readonly CarbonImmutable $at,
        public readonly DeadlineMoment $moment,
        /** Until when late work is accepted, where that has an end. */
        public readonly ?CarbonImmutable $lateUntil = null,
        /** Null for teachers. */
        public readonly ?DeadlineStatus $status = null,
        /** How many students handed it in. Null for students, and where nothing is handed in. */
        public readonly ?int $submitted = null,
        /** How many students take part in the course. Null for students. */
        public readonly ?int $students = null,
        /** Whether students see it. */
        public readonly bool $isVisible = true,
        /** Whether this student has more time than the class. */
        public readonly bool $isExtended = false,
    ) {}
}
