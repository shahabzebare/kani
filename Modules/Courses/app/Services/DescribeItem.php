<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Data\ContentItemData;
use Modules\Courses\Models\ContentItem;

final readonly class DescribeItem
{
    public function describe(ContentItem $item): ContentItemData
    {
        return new ContentItemData(
            id: $item->id,
            courseId: $item->course_id,
            sectionId: $item->section_id,
            type: $item->type,
            title: $item->title,
            description: $item->description,
            showDescription: $item->show_description,
            isVisible: $item->is_visible,
            updatedAt: $item->content_updated_at,
        );
    }
}
