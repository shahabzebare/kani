<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Core\Contracts\RichText;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Services\CourseStructure;

final readonly class UpdateContentItem
{
    public function __construct(
        private CourseStructure $structure,
        private RichText $richText,
    ) {}

    public function handle(int $itemId, ActivityDetailsData $details): void
    {
        $item = ContentItem::query()->notDeleted()->findOrFail($itemId);

        $this->structure->change($item->course_id, fn (): bool => $item->update([
            'title' => $details->title,
            'description' => $this->richText->clean($details->description),
            'show_description' => $details->showDescription,
            'is_visible' => $details->isVisible,
            'content_updated_at' => now(),
        ]));
    }
}
