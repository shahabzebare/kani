<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\ContentItemFile;
use Modules\Courses\Services\ActivityTypes;
use Modules\Files\Contracts\FileLibrary;

/**
 * Deletes items for good, with their files and everything a type keeps about them.
 */
final readonly class PurgeItems
{
    public function __construct(
        private ActivityTypes $types,
        private FileLibrary $files,
    ) {}

    /**
     * @param  list<ContentItem>  $items
     */
    public function handle(array $items): void
    {
        $byType = [];

        foreach ($items as $item) {
            $byType[$item->type][] = $item->id;
        }

        DB::transaction(function () use ($byType): void {
            foreach ($byType as $type => $ids) {
                $this->types->get($type)->purge($ids);
                $this->files->delete(ContentItemFile::query()->ofItems($ids)->fileIds());
                ContentItem::query()->whereKey($ids)->delete();
            }
        });
    }
}
