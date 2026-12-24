<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\OwnCourseData;

/**
 * The courses a person takes part in, for pages that show something from all of them.
 */
interface OwnCourses
{
    /**
     * Without archived and deleted ones, and for students without those they can't see yet. The one they opened last
     * comes first. Any number costs the same few queries.
     *
     * @return list<OwnCourseData>
     */
    public function of(int $userId): array;
}
