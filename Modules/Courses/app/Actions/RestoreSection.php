<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Courses\Events\RecycleBinChanged;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

final readonly class RestoreSection
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(CourseSection $section): void
    {
        $this->structure->change($section->course_id, function () use ($section): void {
            $restored = ['deleted_at' => null, 'deleted_by' => null, 'delete_batch_id' => null];

            ContentItem::query()->where('delete_batch_id', $section->delete_batch_id)->update($restored);
            $section->update([...$restored, 'position' => CourseSection::query()->nextPosition($section->course_id)]);
            event(new RecycleBinChanged($section->course_id));
        });
    }
}
