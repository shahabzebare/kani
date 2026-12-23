<?php

declare(strict_types=1);

namespace Modules\Courses\Contracts;

use Modules\Courses\Enums\FilePurpose;
use Modules\Files\Data\FileData;

/**
 * The files teachers add to items of any type. Whoever may open the item may open its files.
 *
 * Files a student hands in don't belong here: link those in a table of your own with your own GrantsFileAccess.
 */
interface ContentFiles
{
    /**
     * Makes these the item's files for one purpose, in this order. New ids must be uploads of this person, and files
     * that are no longer listed are deleted.
     *
     * @param  list<string>  $fileIds
     */
    public function sync(int $itemId, FilePurpose $purpose, array $fileIds, int $userId): void;

    /**
     * @param  list<int>  $itemIds
     * @return array<int, list<FileData>> keyed by item id, with an entry for every id
     */
    public function ofItems(array $itemIds, FilePurpose $purpose): array;
}
