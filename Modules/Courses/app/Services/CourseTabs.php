<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;
use Modules\Users\Enums\Ability;

final readonly class CourseTabs implements ProvidesCourseTabs
{
    public function tabs(CourseAccessData $course): array
    {
        $tabs = [new CourseTabData('course', __('courses.tab.course'), route('courses.show', $course->courseId, false), 10)];

        if ($course->can(Ability::ViewMembers)) {
            $tabs[] = new CourseTabData('members', __('courses.tab.members'), route('courses.members.index', $course->courseId, false), 20);
        }

        if ($course->can(Ability::EditCourseSettings)) {
            $tabs[] = new CourseTabData('settings', __('courses.tab.settings'), route('courses.edit', $course->courseId, false), 90);
        }

        return $tabs;
    }
}
