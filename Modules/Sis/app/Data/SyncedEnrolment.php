<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Modules\Courses\Enums\CourseRole;

/**
 * One person in one course, as the student system knows it.
 */
final readonly class SyncedEnrolment
{
    /**
     * @param  string  $id  stays the same from day to day
     * @param  string  $courseCode  SyncedCourse::$code
     * @param  string  $personId  SyncedPerson::$id
     * @param  CourseRole|null  $role  null when Kani has no role like it. The person is then reported, not removed
     * @param  string  $roleName  the role as the student system calls it, for that report
     */
    public function __construct(
        public string $id,
        public string $courseCode,
        public string $personId,
        public ?CourseRole $role,
        public string $roleName = '',
    ) {}
}
