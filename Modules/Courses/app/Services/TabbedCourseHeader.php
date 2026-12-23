<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseHeaderData;
use Modules\Courses\Data\CourseTabData;

final readonly class TabbedCourseHeader implements CourseHeader
{
    /**
     * @param  iterable<ProvidesCourseTabs>  $providers
     */
    public function __construct(#[Tag(ProvidesCourseTabs::class)] private iterable $providers) {}

    public function of(CourseAccessData $course): CourseHeaderData
    {
        $tabs = [];

        foreach ($this->providers as $provider) {
            $tabs = [...$tabs, ...$provider->tabs($course)];
        }

        usort($tabs, fn (CourseTabData $first, CourseTabData $second): int => $first->order <=> $second->order);

        return new CourseHeaderData(
            id: $course->courseId,
            code: $course->code,
            title: $course->title,
            url: route('courses.show', $course->courseId, false),
            isVisible: $course->isVisible,
            isArchived: $course->isArchived,
            tabs: $tabs,
        );
    }
}
