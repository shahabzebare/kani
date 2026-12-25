<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\MemberStatus;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Courses\Models\CourseMember;
use Modules\Courses\Models\CourseMemberSource;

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

    /**
     * Members whom the student system lists, whoever else added them.
     */
    public function fromStudentSystem(): self
    {
        return $this->whereIn('id', CourseMemberSource::query()->fromStudentSystem()->select('course_member_id'));
    }

    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }

    public function inGroup(int $groupId): self
    {
        return $this->whereIn('id', CourseGroupMember::query()->inGroup($groupId)->select('course_member_id'));
    }

    public function notInGroup(int $groupId): self
    {
        return $this->whereNotIn('id', CourseGroupMember::query()->inGroup($groupId)->select('course_member_id'));
    }

    /**
     * One row for each group that a member is in, with its group_id.
     */
    public function joinGroups(int $courseId): self
    {
        return $this->joinSub(CourseGroupMember::query()->inCourse($courseId)->select('group_id', 'course_member_id'), 'g', 'g.course_member_id', '=', 'course_members.id');
    }

    public function withoutGroup(): self
    {
        return $this->whereNotExists(CourseGroupMember::query()->whereColumn('course_member_id', 'course_members.id'));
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
