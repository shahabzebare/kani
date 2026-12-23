<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseMember;
use Modules\Courses\Services\CourseVisit;

final readonly class RecordCourseVisit
{
    private const int MINUTES = 5;

    /**
     * Writes at most once every few minutes, because a class of 200 opens the page many times an hour.
     */
    public function handle(CourseVisit $visit): void
    {
        $course = $visit->course;

        if ($course->member_id === null || $course->member_last_accessed_at?->isAfter(now()->subMinutes(self::MINUTES)) === true) {
            return;
        }

        CourseMember::query()->whereKey($course->member_id)->toBase()->update(['last_accessed_at' => now()]);
    }
}
