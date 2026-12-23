<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Data\ContentItemData;

/**
 * How an activity module puts its items on the course page.
 *
 * Nothing here checks abilities. Ask CourseAccess for Ability::EditCourseContent first.
 */
interface CourseContents
{
    /**
     * Adds an item at the end of a section. Call it in the transaction that writes your own row.
     *
     * @return int the content item's id, which is also the primary key of your row
     */
    public function add(int $sectionId, string $type, ActivityDetailsData $details, int $userId): int;

    public function update(int $itemId, ActivityDetailsData $details): void;

    /**
     * Shows changed facts on the course page, such as a new due date. update() does this too.
     */
    public function refresh(int $itemId): void;

    /**
     * Items in the recycle bin and unknown ids are left out of the result.
     *
     * @param  list<int>  $itemIds
     * @return array<int, ContentItemData> keyed by item id
     */
    public function findMany(array $itemIds): array;
}
