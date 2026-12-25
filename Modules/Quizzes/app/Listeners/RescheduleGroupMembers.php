<?php

declare(strict_types=1);

namespace Modules\Quizzes\Listeners;

use Modules\Courses\Events\GroupMembersChanged;
use Modules\Quizzes\Jobs\RunRescheduleStudents;

/**
 * Somebody who joins or leaves a group in the middle of a quiz gets or loses the extra time of that group. The same
 * happens when the group is deleted, so this never asks for the group itself.
 */
final readonly class RescheduleGroupMembers
{
    public function handle(GroupMembersChanged $event): void
    {
        dispatch(new RunRescheduleStudents($event->courseId, $event->userIds));
    }
}
