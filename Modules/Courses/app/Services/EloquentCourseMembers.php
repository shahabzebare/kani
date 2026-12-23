<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Contracts\CourseMembers;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;

final readonly class EloquentCourseMembers implements CourseMembers
{
    public function activeIds(int $courseId, CourseRole $role): array
    {
        return CourseMember::query()->inCourse($courseId)->active()->withRole($role)->userIds();
    }
}
