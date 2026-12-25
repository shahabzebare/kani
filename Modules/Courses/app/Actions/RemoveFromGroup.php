<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseGroupMember;

final readonly class RemoveFromGroup
{
    public function handle(CourseGroup $group, int $memberId): void
    {
        CourseGroupMember::query()->inGroup($group->id)->where('course_member_id', $memberId)->delete();
    }
}
