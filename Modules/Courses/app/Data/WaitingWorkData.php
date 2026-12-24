<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An activity with work that waits for a grade.
 */
final class WaitingWorkData extends Data
{
    public function __construct(
        /** The type of the activity: "assignment". */
        public readonly string $type,
        public readonly int $id,
        public readonly int $courseId,
        public readonly string $title,
        /** The page where it is graded. */
        public readonly string $url,
        public readonly int $count,
        /** When the oldest of it was handed in. */
        public readonly CarbonImmutable $since,
    ) {}
}
