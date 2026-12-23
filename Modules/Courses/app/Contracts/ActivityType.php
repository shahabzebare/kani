<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Enums\ActivityGroup;

/**
 * One kind of item on the course page, such as a page, an assignment or a quiz.
 *
 * Courses never knows the types by name. A module adds its own in three steps:
 *
 * 1. A migration inserts a row in content_types, and gives the details table the content item's id as primary key.
 * 2. The module's service provider tags its implementation with this interface's name:
 *    $this->app->tag(AssignmentActivity::class, ActivityType::class);
 * 3. Its create action calls CourseContents::add() and writes its own row with the id it returns.
 *
 * The type then appears in "Add content", on the course page, in the recycle bin and in "Duplicate".
 */
interface ActivityType
{
    /**
     * The key in content_types.
     */
    public function key(): string;

    public function group(): ActivityGroup;

    /**
     * The name of an icon of the front end.
     */
    public function icon(): string;

    /**
     * Translated, such as "Assignment".
     */
    public function label(): string;

    /**
     * Translated, one sentence for a teacher who is choosing what to add.
     */
    public function description(): string;

    /**
     * What the course page shows beside the title, for all items of this type in a course at once.
     *
     * The answer is cached for everyone in the course, so it must not depend on the reader or their language. Call
     * CourseContents::refresh() when a fact changes. Items without facts may be left out.
     *
     * @param  list<int>  $itemIds
     * @return array<int, ActivityFactsData> keyed by item id
     */
    public function facts(array $itemIds): array;

    public function url(int $itemId): string;

    public function editUrl(int $itemId): string;

    /**
     * The form for a new item in this section.
     */
    public function createUrl(int $sectionId): string;

    /**
     * Copies the details of one item to another. The new item, its description and its files exist already.
     *
     * @param  array<string, string>  $fileIds  new file id, keyed by the old one, to replace images in texts
     */
    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void;

    /**
     * Runs just before items are deleted for good. Files linked through ContentFiles and rows with a cascading foreign
     * key go by themselves, so this is only for what is left, such as files of submissions.
     *
     * @param  list<int>  $itemIds
     */
    public function purge(array $itemIds): void;
}
