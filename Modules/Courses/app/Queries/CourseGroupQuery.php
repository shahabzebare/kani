<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Courses\Models\CourseMember;

/**
 * @extends Builder<CourseGroup>
 */
final class CourseGroupQuery extends Builder
{
    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }

    /**
     * Adds is_own: whether this person is in the group.
     */
    public function withOwn(int $userId): self
    {
        return $this->select('course_groups.*')->selectSub(
            CourseGroupMember::query()->selectRaw('count(*) > 0')
                ->whereColumn('group_id', 'course_groups.id')
                ->whereIn('course_member_id', CourseMember::query()->whereColumn('course_members.course_id', 'course_groups.course_id')->enrolled()->where('user_id', $userId)->select('id')),
            'is_own',
        );
    }
}
