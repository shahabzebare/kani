<?php

declare(strict_types=1);

namespace Modules\Grades\Contracts;

use Illuminate\Validation\ValidationException;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Grades\Data\CategoryOptionData;
use Modules\Grades\Data\GradeColumnData;

/**
 * How an activity, such as an assignment or a quiz, gets its column in the gradebook.
 *
 * The maximum and the pass mark are stored only there, so read them from here. The column shows the title of the
 * content item, and leaves the totals while the item is in the recycle bin.
 *
 * Nothing here checks abilities. Call the writing methods in the transaction that changes your own row.
 */
interface ActivityColumns
{
    /**
     * Adds or changes the column. Null takes it out of the gradebook, for an activity without a mark; saving it again
     * later brings it back with its marks.
     *
     * @throws ValidationException on maxPoints, passPoints or categoryId, also when the column is locked or when an
     *                             override is higher than the new maximum
     */
    public function save(int $contentItemId, int $courseId, ?ActivityColumnData $column, ?int $actorId): void;

    /**
     * Activities without a column are left out of the result.
     *
     * @param  list<int>  $contentItemIds
     * @return array<int, GradeColumnData> keyed by content item id
     */
    public function findMany(array $contentItemIds): array;

    /**
     * For the category field of your form.
     *
     * @return list<CategoryOptionData>
     */
    public function categories(int $courseId): array;

    /**
     * Gives a duplicated activity the same column, without marks. Call it from ActivityType::duplicate().
     */
    public function copy(int $fromContentItemId, int $toContentItemId): void;

    /**
     * Deletes columns and marks for good. Call it from ActivityType::purge(), or the content item can't be deleted.
     * The grade history stays.
     *
     * @param  list<int>  $contentItemIds
     */
    public function purge(array $contentItemIds): void;
}
