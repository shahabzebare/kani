<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Data\ItemPlaceData;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class MoveItem
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(ContentItem $item, ItemPlaceData $place): void
    {
        $this->structure->change($item->course_id, function () use ($item, $place): void {
            $section = CourseSection::query()->ofCourse($item->course_id)->findOrFail($place->sectionId);
            $others = array_values(array_diff(ContentItem::query()->notDeleted()->idsInSection($section->id), [$item->id]));
            array_splice($others, $place->position, 0, [$item->id]);

            ContentItem::query()->placeInOrder($section->id, $others);
        });
    }
}
