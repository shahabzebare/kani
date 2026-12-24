<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Core\Data\SyncLoss;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Data\SyncedMember;
use Modules\Courses\Data\SyncedTerm;

/**
 * How the Sis module writes terms, courses and course members.
 *
 * It never deletes or hides a course and never deletes a membership, so a person's work and grades always stay. Saving
 * the same records twice changes nothing the second time.
 */
interface SyncsCourses
{
    /**
     * @param  list<SyncedTerm>  $terms
     */
    public function saveTerms(array $terms): SyncResult;

    /**
     * Creates courses, hidden until a teacher shows them, and keeps department, term and title up to date.
     *
     * @param  list<SyncedCourse>  $courses
     * @param  bool  $updatesTitles  whether the student system also decides the title of a course that exists
     */
    public function saveCourses(array $courses, bool $updatesTitles): SyncResult;

    /**
     * Courses of a term that are not in this complete list. They stay as they are.
     *
     * @param  list<string>  $codes
     * @return list<SyncProblem>
     */
    public function missingCourses(string $termCode, array $codes): array;

    /**
     * The courses of a term that the student system may change: not archived and not deleted.
     *
     * @return array<array-key, int> course ids, keyed by the code in the student system
     */
    public function courseIds(string $termCode): array;

    /**
     * How many people the student system has put in each course of a term.
     *
     * @return array<int, int> keyed by course id
     */
    public function memberCounts(string $termCode): array;

    /**
     * Brings one course in line with its complete list of members.
     *
     * Members who are not in the list are only proposed as losses. Pass those to removeMembers() to carry them out.
     *
     * @param  list<SyncedMember>  $members
     */
    public function saveMembers(int $courseId, array $members): SyncResult;

    /**
     * Ends the access that these members have through the student system. Somebody who was also added by hand stays.
     *
     * @param  list<SyncLoss>  $losses
     */
    public function removeMembers(array $losses): SyncResult;
}
