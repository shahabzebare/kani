<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Courses\Models\CourseMember;

final readonly class AddToGroup
{
    /**
     * People of another course, and people who left, are passed over.
     *
     * @param  list<int>  $memberIds
     * @return int how many people are new in the group
     */
    public function handle(CourseGroup $group, array $memberIds, int $addedBy): int
    {
        $members = CourseMember::query()->inCourse($group->course_id)->enrolled()->whereIntegerInRaw('id', $memberIds)->get(['id'])->all();

        return CourseGroupMember::query()->insertOrIgnore(array_values(array_map(fn (CourseMember $member): array => [
            'group_id' => $group->id,
            'course_member_id' => $member->id,
            'course_id' => $group->course_id,
            'added_by' => $addedBy,
        ], $members)));
    }
}
