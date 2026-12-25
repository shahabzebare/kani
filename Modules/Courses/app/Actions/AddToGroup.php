<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Events\GroupMembersChanged;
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
        $members = CourseMember::query()->inCourse($group->course_id)->enrolled()->notInGroup($group->id)->whereIntegerInRaw('id', $memberIds)->get(['id', 'user_id'])->all();

        if ($members === []) {
            return 0;
        }

        $added = CourseGroupMember::query()->insertOrIgnore(array_values(array_map(fn (CourseMember $member): array => [
            'group_id' => $group->id,
            'course_member_id' => $member->id,
            'course_id' => $group->course_id,
            'added_by' => $addedBy,
        ], $members)));
        event(new GroupMembersChanged($group->course_id, $group->id, array_values(array_map(fn (CourseMember $member): int => $member->user_id, $members))));

        return $added;
    }
}
