<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Contracts\RichText;
use Modules\Courses\Data\NewCourseData;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CampusDates;
use Modules\Courses\Services\CourseSearchText;

final readonly class CreateCourse
{
    public function __construct(
        private CampusDates $dates,
        private RichText $richText,
        private AddMembers $addMembers,
        private CourseSearchText $searchText,
    ) {}

    public function handle(NewCourseData $form, int $userId): int
    {
        return DB::transaction(function () use ($form, $userId): int {
            $settings = $form->settings;
            $course = Course::query()->create([
                'org_unit_id' => $settings->orgUnitId,
                'term_id' => $settings->termId,
                'code' => $settings->code,
                'title' => $settings->title,
                'alt_title' => $settings->altTitle,
                'search_text' => $this->searchText->from($settings->code, $settings->title, $settings->altTitle),
                'summary' => $this->richText->clean($settings->summary),
                'starts_at' => $this->dates->startOf($settings->startsOn),
                'ends_at' => $settings->endsOn === null ? null : $this->dates->endOf($settings->endsOn),
                'is_visible' => $settings->isVisible,
                'show_week_dates' => $settings->showWeekDates,
                'hidden_sections' => $settings->hiddenSections,
                'created_by' => $userId,
            ]);

            $usual = $settings->termId === null ? 'courses.sections_without_term' : 'courses.sections_in_term';

            CourseSection::query()->insert(array_map(
                fn (int $position): array => ['course_id' => $course->id, 'position' => $position],
                range(0, $form->sectionCount ?? config()->integer($usual)),
            ));

            $this->addMembers->handle($course->id, $form->teacherIds, CourseRole::Teacher, $userId);

            return $course->id;
        });
    }
}
