<?php

declare(strict_types=1);

namespace Modules\Courses\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Modules\Courses\Enums\CourseRole;

final readonly class CourseMembersAdded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public int $courseId,
        public array $userIds,
        public CourseRole $role,
    ) {}
}
