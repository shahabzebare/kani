<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Enums\CourseRole;

interface CourseMembers
{
    /**
     * Members who take part now: not suspended and within the dates of their membership.
     *
     * @return list<int> user ids
     */
    public function activeIds(int $courseId, CourseRole $role): array;
}
