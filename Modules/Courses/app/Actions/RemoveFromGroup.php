<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Events\GroupMembersChanged;
use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseGroupMember;
use Modules\Courses\Models\CourseMember;

final readonly class RemoveFromGroup
{
    public function handle(CourseGroup $group, int $memberId): void
    {
        $removed = CourseGroupMember::query()->inGroup($group->id)->where('course_member_id', $memberId)->delete();

        if ($removed > 0) {
            event(new GroupMembersChanged($group->course_id, $group->id, [CourseMember::query()->findOrFail($memberId)->user_id]));
        }
    }
}
