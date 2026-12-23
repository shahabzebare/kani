<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Actions\AddContentItem;
use Modules\Courses\Actions\UpdateContentItem;
use Modules\Courses\Contracts\CourseContents;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Models\ContentItem;

final readonly class EloquentCourseContents implements CourseContents
{
    public function __construct(
        private AddContentItem $addContentItem,
        private UpdateContentItem $updateContentItem,
        private CourseStructure $structure,
        private DescribeItem $describeItem,
    ) {}

    public function add(int $sectionId, string $type, ActivityDetailsData $details, int $userId): int
    {
        return $this->addContentItem->handle($sectionId, $type, $details, $userId);
    }

    public function update(int $itemId, ActivityDetailsData $details): void
    {
        $this->updateContentItem->handle($itemId, $details);
    }

    public function refresh(int $itemId): void
    {
        $item = ContentItem::query()->findOrFail($itemId);

        $this->structure->change($item->course_id, fn (): int => ContentItem::query()->whereKey($itemId)->update(['content_updated_at' => now()]));
    }

    public function findMany(array $itemIds): array
    {
        $found = [];

        foreach (ContentItem::query()->notDeleted()->whereKey($itemIds)->get() as $item) {
            $found[$item->id] = $this->describeItem->describe($item);
        }

        return $found;
    }
}
