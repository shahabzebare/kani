<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Carbon\CarbonImmutable;
use Modules\Courses\Data\DeadlineData;

/**
 * Tells what is due in many courses at once. Every module with dates implements it for its own activities.
 *
 * Tag the implementation with this interface's name in the module's service provider. Each method may cost one query,
 * whatever the number of courses. The caller has checked the courses with OwnCourses. The module checks the items: a
 * student never gets one that is hidden, sits in a hidden section or is deleted.
 */
interface ProvidesDeadlines
{
    /**
     * What a student has to do or has done. A status never gives away a grade that isn't released.
     *
     * @param  non-empty-list<int>  $courseIds  where this person is a student
     * @param  CarbonImmutable|null  $from  null for everything before
     * @param  CarbonImmutable|null  $until  null for everything after
     * @return list<DeadlineData>
     */
    public function ofStudent(int $userId, array $courseIds, ?CarbonImmutable $from, ?CarbonImmutable $until): array;

    /**
     * What is due for the students of these courses, with how many handed it in. Hidden items are included and marked.
     *
     * @param  non-empty-list<int>  $courseIds  where the reader may see submissions
     * @param  CarbonImmutable|null  $from  null for everything before
     * @param  CarbonImmutable|null  $until  null for everything after
     * @return list<DeadlineData>
     */
    public function ofTeacher(array $courseIds, ?CarbonImmutable $from, ?CarbonImmutable $until): array;
}
