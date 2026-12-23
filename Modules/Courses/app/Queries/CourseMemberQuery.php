<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseMember;

/**
 * @extends Builder<CourseMember>
 */
final class CourseMemberQuery extends Builder
{
    /**
     * Members who take part now.
     */
    public function active(): self
    {
        return $this
            ->where('status', MemberStatus::Active)
            ->whereRaw('coalesce(starts_at <= now(), true)')
            ->whereRaw('coalesce(ends_at > now(), true)');
    }

    /**
     * Everyone the participants page lists, suspended people included.
     */
    public function enrolled(): self
    {
        return $this->where('status', '<>', MemberStatus::Removed);
    }

    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }

    public function withRole(CourseRole $role): self
    {
        return $this->where('role', $role);
    }

    /**
     * @return list<int>
     */
    public function userIds(): array
    {
        return array_values(array_map(fn (CourseMember $member): int => $member->user_id, $this->get(['user_id'])->all()));
    }
}
