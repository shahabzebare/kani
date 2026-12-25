<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Models\CourseGroupMember;

/**
 * @extends Builder<CourseGroupMember>
 */
final class CourseGroupMemberQuery extends Builder
{
    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }

    public function inGroup(int $groupId): self
    {
        return $this->where('group_id', $groupId);
    }
}
