<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Models\Course;

/**
 * A person inside a course that they may open.
 */
final readonly class CourseVisit
{
    public function __construct(
        public Course $course,
        public CourseAccessData $access,
        public int $userId,
    ) {}
}
