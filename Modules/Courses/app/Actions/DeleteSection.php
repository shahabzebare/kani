<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Courses\Events\RecycleBinChanged;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CourseStructure;

/**
 * Puts a section and everything in it in the recycle bin, as one entry.
 */
final readonly class DeleteSection
{
    public function __construct(private CourseStructure $structure) {}

    public function handle(CourseSection $section, int $userId): void
    {
        if ($section->isGeneral()) {
            throw ValidationException::withMessages(['section' => __('courses.general_stays')]);
        }

        $this->structure->change($section->course_id, function () use ($section, $userId): void {
            $deletion = ['deleted_at' => now(), 'deleted_by' => $userId, 'delete_batch_id' => (string) Str::uuid7()];

            // Its items keep their positions, so that the section comes back in the same order.
            ContentItem::query()->notDeleted()->where('section_id', $section->id)->update($deletion);
            $section->update([...$deletion, 'position' => null]);
            Course::query()->whereKey($section->course_id)->where('highlighted_section_id', $section->id)->update(['highlighted_section_id' => null]);
            CourseSection::query()->placeInOrder(CourseSection::query()->ofCourse($section->course_id)->ids());
            event(new RecycleBinChanged($section->course_id));
        });
    }
}
