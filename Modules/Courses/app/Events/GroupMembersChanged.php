<?php

declare(strict_types=1);

namespace Modules\Courses\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * These people joined or left a group. For a deleted group it is everyone who was in it, and the group is gone already.
 *
 * Ask CourseGroups who is in the group now. People who leave the course keep their group, and nothing is sent for them.
 */
final readonly class GroupMembersChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public int $courseId,
        public int $groupId,
        public array $userIds,
    ) {}
}
