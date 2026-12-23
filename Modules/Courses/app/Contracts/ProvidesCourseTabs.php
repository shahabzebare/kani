<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseTabData;

/**
 * Adds a module's page to the tabs of every course, such as "Grades".
 *
 * Tag the implementation with this interface's name in the module's service provider. Return translated labels, and
 * only the tabs this person is allowed to open.
 */
interface ProvidesCourseTabs
{
    /**
     * @return list<CourseTabData>
     */
    public function tabs(CourseAccessData $course): array;
}
