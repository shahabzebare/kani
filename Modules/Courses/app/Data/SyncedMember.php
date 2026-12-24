<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;

/**
 * One enrolment or teaching assignment in the student system. A person may have several in the same course.
 */
final readonly class SyncedMember
{
    /**
     * @param  string  $enrolmentId  the enrolment's id in the student system
     * @param  CourseRole|null  $role  null when the student system uses a role that Kani can't translate
     * @param  string  $roleName  the role as the student system calls it
     */
    public function __construct(
        public string $enrolmentId,
        public int $userId,
        public ?CourseRole $role,
        public string $roleName = '',
    ) {}
}
