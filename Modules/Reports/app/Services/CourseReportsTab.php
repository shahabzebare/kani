<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;
use Modules\Reports\Enums\ReportKind;
use Modules\Users\Enums\Ability;

/**
 * Doesn't use CourseReports: that one needs the course header, which needs the tabs.
 */
final readonly class CourseReportsTab implements ProvidesCourseTabs
{
    public function tabs(CourseAccessData $course): array
    {
        return array_any(ReportKind::cases(), fn (ReportKind $kind): bool => array_all($kind->needs(), fn (Ability $ability): bool => $course->can($ability)))
            ? [new CourseTabData('reports', __('reports.title'), route('courses.reports', $course->courseId, false), 70)]
            : [];
    }
}
