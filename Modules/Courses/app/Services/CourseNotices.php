<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Courses\Contracts\ProvidesCourseNotices;
use Modules\Courses\Data\CourseNoticeData;

/**
 * Gathers the notices of every module.
 */
final readonly class CourseNotices
{
    /**
     * @param  iterable<ProvidesCourseNotices>  $providers
     */
    public function __construct(#[Tag(ProvidesCourseNotices::class)] private iterable $providers) {}

    /**
     * @return list<CourseNoticeData>
     */
    public function of(CourseVisit $visit): array
    {
        $notices = [];

        foreach ($this->providers as $provider) {
            $notices = [...$notices, ...$provider->notices($visit->access, $visit->userId)];
        }

        return $notices;
    }
}
