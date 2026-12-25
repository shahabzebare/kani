<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseGroupData;
use Modules\Courses\Data\GroupChoice;

/**
 * The groups of a course, such as sections and lab groups, and who is in them.
 *
 * A person can be in several groups of a course, or in none. Teachers and assistants can be in groups too. Being in a
 * group gives nobody rights and takes none away. Groups contain everyone who hasn't left the course, also suspended
 * people, so combine the ids with your own list, such as CourseMembers::activeIds().
 */
interface CourseGroups
{
    /**
     * In the order of their names, "Lab 2" before "Lab 10".
     *
     * @return list<CourseGroupData>
     */
    public function of(int $courseId): array;

    /**
     * For a list of people that the reader can limit to one group: what to offer, and who is in the chosen group.
     * Staff can choose every group and find theirs first. Students can choose the groups they are in. An id that
     * isn't on offer, such as a deleted group, counts as no choice. Two queries at most.
     */
    public function choose(CourseAccessData $course, int $userId, ?int $groupId): GroupChoice;

    /**
     * Which groups these people are in.
     *
     * @param  list<int>  $userIds
     * @return array<int, non-empty-list<int>> group ids keyed by user id. People without a group are left out
     */
    public function idsByUser(int $courseId, array $userIds): array;

    /**
     * Who is in a group. Nobody when the group isn't in this course.
     *
     * @return list<int> user ids
     */
    public function memberIds(int $courseId, int $groupId): array;
}
