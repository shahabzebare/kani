<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Events\GroupMembersChanged;
use Modules\Courses\Models\CourseGroup;
use Modules\Courses\Models\CourseMember;

/**
 * Its people stay in the course with all their work.
 */
final readonly class DeleteGroup
{
    public function handle(CourseGroup $group): void
    {
        DB::transaction(function () use ($group): void {
            $people = CourseMember::query()->inCourse($group->course_id)->inGroup($group->id)->orderBy('user_id')->get(['user_id'])->all();
            $group->delete();

            if ($people !== []) {
                event(new GroupMembersChanged($group->course_id, $group->id, array_values(array_map(fn (CourseMember $member): int => $member->user_id, $people))));
            }
        });
    }
}
