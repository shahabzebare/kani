<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;

final readonly class CommunicationTabs implements ProvidesCourseTabs
{
    public function tabs(CourseAccessData $course): array
    {
        return [
            new CourseTabData('announcements', __('announcements.title'), route('courses.announcements.index', $course->courseId, false), 12),
            new CourseTabData('discussions', __('discussions.title'), route('courses.discussions.index', $course->courseId, false), 14),
        ];
    }
}
