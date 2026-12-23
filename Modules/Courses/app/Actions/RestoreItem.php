<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Events\RecycleBinChanged;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class RestoreItem
{
    public function __construct(private CourseStructure $structure) {}

    /**
     * Puts the item at the end of its section, or of the general section when its own is gone.
     */
    public function handle(ContentItem $item): void
    {
        $this->structure->change($item->course_id, function () use ($item): void {
            $sections = CourseSection::query()->ofCourse($item->course_id)->ids();
            $sectionId = in_array($item->section_id, $sections, true) ? $item->section_id : $sections[0];

            $item->update([
                'deleted_at' => null,
                'deleted_by' => null,
                'section_id' => $sectionId,
                'position' => ContentItem::query()->nextPosition($sectionId),
            ]);
            event(new RecycleBinChanged($item->course_id));
        });
    }
}
