<?php

declare(strict_types=1);

namespace Modules\Assignments\Listeners;

use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\Models\AssignmentExtension;
use Modules\Courses\Events\GroupMembersChanged;

/**
 * Somebody who joins or leaves a group gets or loses its extensions, and their late penalties follow. After a group is
 * deleted its extensions are gone too, and grades that were worked out with them stay.
 */
final readonly class UpdatePenaltiesOfGroup
{
    public function handle(GroupMembersChanged $event): void
    {
        foreach (AssignmentExtension::query()->assignmentIdsOfGroup($event->courseId, $event->groupId) as $assignmentId) {
            dispatch(new RunRecalculatePenalties($assignmentId, $event->userIds));
        }
    }
}
