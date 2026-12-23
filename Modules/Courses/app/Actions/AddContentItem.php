<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Core\Contracts\RichText;
use Modules\Courses\Data\ActivityDetailsData;
use Modules\Courses\Events\ContentItemAdded;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\ActivityTypes;
use Modules\Courses\Services\CourseStructure;

final readonly class AddContentItem
{
    public function __construct(
        private CourseStructure $structure,
        private RichText $richText,
        private ActivityTypes $types,
    ) {}

    public function handle(int $sectionId, string $type, ActivityDetailsData $details, int $userId): int
    {
        $this->types->get($type);
        $section = CourseSection::query()->notDeleted()->findOrFail($sectionId);

        return $this->structure->change($section->course_id, function () use ($section, $type, $details, $userId): int {
            $item = ContentItem::query()->create([
                'course_id' => $section->course_id,
                'section_id' => $section->id,
                'position' => ContentItem::query()->nextPosition($section->id),
                'type' => $type,
                'title' => $details->title,
                'description' => $this->richText->clean($details->description),
                'show_description' => $details->showDescription,
                'is_visible' => $details->isVisible,
                'created_by' => $userId,
            ]);

            event(new ContentItemAdded($section->course_id, $item->id, $type, $userId));

            return $item->id;
        });
    }
}
