<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Enums\FilePurpose;
use Modules\Courses\Models\ContentItemFile;

/**
 * @extends Builder<ContentItemFile>
 */
final class ContentItemFileQuery extends Builder
{
    /**
     * @param  list<int>  $itemIds
     */
    public function ofItems(array $itemIds): self
    {
        return $this->whereIn('content_item_id', $itemIds)->orderBy('position');
    }

    public function for(FilePurpose $purpose): self
    {
        return $this->where('purpose', $purpose);
    }

    /**
     * @return list<string>
     */
    public function fileIds(): array
    {
        return array_values(array_map(fn (ContentItemFile $link): string => $link->file_id, $this->get(['file_id'])->all()));
    }
}
