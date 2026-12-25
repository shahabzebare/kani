<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Modules\Core\Contracts\RichText;
use Modules\Courses\Data\CourseSettingsData;
use Modules\Courses\Models\Course;
use Modules\Courses\Services\CampusDates;
use Modules\Courses\Services\CourseSearchText;
use Modules\Courses\Services\CourseStructure;

final readonly class UpdateCourse
{
    public function __construct(
        private CourseStructure $structure,
        private CampusDates $dates,
        private RichText $richText,
        private CourseSearchText $searchText,
    ) {}

    /**
     * @param  bool  $asStaff  only staff move a course to another code, unit or term. For a teacher those stay the same
     */
    public function handle(Course $course, CourseSettingsData $form, bool $asStaff): void
    {
        $this->structure->change($course->id, function () use ($course, $form, $asStaff): void {
            Course::query()->whereKey($course->id)->update([
                'title' => $form->title,
                'alt_title' => $form->altTitle,
                'search_text' => $this->searchText->from($asStaff ? $form->code : $course->code, $form->title, $form->altTitle),
                'summary' => $this->richText->clean($form->summary),
                'starts_at' => $this->dates->startOf($form->startsOn),
                'ends_at' => $form->endsOn === null ? null : $this->dates->endOf($form->endsOn),
                'is_visible' => $form->isVisible,
                'show_week_dates' => $form->showWeekDates,
                'hidden_sections' => $form->hiddenSections,
                ...$asStaff ? ['code' => $form->code, 'org_unit_id' => $form->orgUnitId, 'term_id' => $form->termId] : [],
            ]);
        });
    }
}
