<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;
use Modules\Users\Enums\Ability;

/**
 * Students find their assignments on the course page. Graders also get a list of what waits for them.
 */
final readonly class AssignmentTabs implements ProvidesCourseTabs
{
    public function tabs(CourseAccessData $course): array
    {
        return $course->can(Ability::ViewSubmissions)
            ? [new CourseTabData('assignments', __('assignments.tab'), route('assignments.index', $course->courseId, false), 40)]
            : [];
    }
}
