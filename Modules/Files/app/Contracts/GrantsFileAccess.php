<?php

declare(strict_types=1);

namespace Modules\Files\Contracts;

/**
 * Decides who may open the files a module has linked.
 *
 * Tag the implementation with this interface's name in the module's service provider. A file whose link table has no
 * implementation can't be opened by anyone.
 */
interface GrantsFileAccess
{
    /**
     * The link table this decides about, such as "content_item_files".
     */
    public function linkedAs(): string;

    public function canOpen(string $fileId, int $userId): bool;
}
