<?php

declare(strict_types=1);

namespace Modules\Grades\Contracts;

use Modules\Grades\Data\ActivityMarkData;
use Modules\Grades\Data\GradebookMarkData;

/**
 * How an activity sends its marks to the gradebook.
 *
 * Every call takes any number of students and costs the same few queries, so send a whole class at once. Call it in
 * the transaction that changes your own marks, as late as you can: it holds a lock on the course's gradebook until the
 * commit. Totals follow from a queued job a few seconds later, never in your request.
 *
 * Only what really changed is written, so sending the same marks twice is harmless. An activity without a column is
 * ignored. A teacher's override and a locked column keep their value, whatever the activity sends.
 */
interface ActivityMarks
{
    /**
     * @param  list<ActivityMarkData>  $marks  at most one per student
     * @param  string  $source  what set the marks, for the grade history: lower case and underscores, such as "quiz"
     * @param  int|null  $actorId  null when no person did, such as automatic grading
     */
    public function record(int $contentItemId, array $marks, string $source, ?int $actorId): void;

    /**
     * Shows marks sent earlier to their students. Marks that were released before keep their time.
     *
     * @param  list<int>|null  $userIds  null for everyone
     */
    public function release(int $contentItemId, ?array $userIds, string $source, ?int $actorId): void;

    /**
     * Hides released marks from their students again.
     *
     * @param  list<int>|null  $userIds  null for everyone
     */
    public function unrelease(int $contentItemId, ?array $userIds, string $source, ?int $actorId): void;

    /**
     * What the gradebook did with these students' marks. Students without anything in the column are left out.
     *
     * @param  list<int>  $userIds
     * @return array<int, GradebookMarkData> keyed by user id
     */
    public function findMany(int $contentItemId, array $userIds): array;
}
