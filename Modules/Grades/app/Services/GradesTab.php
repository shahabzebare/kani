<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;
use Modules\Users\Enums\Ability;

final readonly class GradesTab implements ProvidesCourseTabs
{
    public function tabs(CourseAccessData $course): array
    {
        return $course->can(Ability::ViewGradebook) || $course->can(Ability::ViewOwnGrades)
            ? [new CourseTabData('grades', __('grades.tab'), route('grades.show', $course->courseId, false), 30)]
            : [];
    }
}
