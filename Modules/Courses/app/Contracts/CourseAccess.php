<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;

/**
 * Whether a person may open a course or an item, and what they may do there. It joins the course role, staff roles,
 * visibility and the archive, so nobody else has to.
 *
 * Null means the person must not learn that it exists: answer 404. For a missing ability inside a course that they may
 * open, call authorize() on the result, which answers 403.
 */
interface CourseAccess
{
    public function course(int $courseId, int $userId): ?CourseAccessData;

    /**
     * A hidden item, or one in a hidden section, is null for people without Ability::ViewHiddenCourses.
     */
    public function item(int $itemId, int $userId): ?ItemAccessData;

    /**
     * For the form that adds an item to a section.
     */
    public function section(int $sectionId, int $userId): ?CourseAccessData;
}
