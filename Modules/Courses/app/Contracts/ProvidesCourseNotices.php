<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseNoticeData;

/**
 * Puts short notices at the top of the course page, such as a new announcement.
 *
 * Tag the implementation with this interface's name in the module's service provider. It runs each time somebody opens
 * the course, so it may cost one small query. Return only what this person may read and hasn't dealt with yet.
 */
interface ProvidesCourseNotices
{
    /**
     * @return list<CourseNoticeData>
     */
    public function notices(CourseAccessData $course, int $userId): array;
}
