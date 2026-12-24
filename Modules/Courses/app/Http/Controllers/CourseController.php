<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Actions\CreateCourse;
use Modules\Courses\Actions\DeleteCourse;
use Modules\Courses\Actions\RecordCourseVisit;
use Modules\Courses\Actions\RestoreCourse;
use Modules\Courses\Actions\SetCourseArchived;
use Modules\Courses\Actions\UpdateCourse;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseSettingsData;
use Modules\Courses\Data\NewCourseData;
use Modules\Courses\Enums\CourseMode;
use Modules\Courses\Models\Course;
use Modules\Courses\Services\ActivityTypes;
use Modules\Courses\Services\CampusDates;
use Modules\Courses\Services\CourseNotices;
use Modules\Courses\Services\CourseOutline;
use Modules\Courses\Services\CoursePeople;
use Modules\Courses\Services\CourseVisits;
use Modules\Courses\Services\DescribeTerm;
use Modules\Courses\Services\PeopleSearch;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Enums\Ability;

final readonly class CourseController
{
    public function __construct(
        private CurrentUser $user,
        private CourseVisits $visits,
        private CourseHeader $header,
        private CampusDates $dates,
        private OrgUnitDirectory $orgUnits,
        private DescribeTerm $describeTerm,
    ) {}

    public function show(int $course, Request $request, CourseOutline $outline, CoursePeople $people, ActivityTypes $types, CourseNotices $notices, RecordCourseVisit $record): Response
    {
        $visit = $this->visits->open($course, $this->user->id());
        $record->handle($visit);

        $seesHidden = $visit->access->can(Ability::ViewHiddenCourses);
        $canEdit = $visit->access->can(Ability::EditCourseContent);
        $mode = $request->enum('mode', CourseMode::class, CourseMode::View);

        if (($mode === CourseMode::Edit && ! $canEdit) || ! $seesHidden) {
            $mode = CourseMode::View;
        }

        return Inertia::render('Courses::Course', [
            'course' => $this->header->of($visit->access),
            'altTitle' => $visit->course->alt_title,
            'summary' => $visit->course->summary,
            'sections' => $outline->sections($visit->course, $seesHidden && $mode !== CourseMode::Student),
            'notices' => $mode === CourseMode::Edit ? [] : $notices->of($visit),
            'highlightedSectionId' => $visit->course->highlighted_section_id,
            // Without week dates the sections are only numbered.
            'startsOn' => $visit->course->show_week_dates ? $this->dates->day($visit->course->starts_at) : null,
            'today' => $this->dates->today(),
            'people' => $people->of($course),
            'types' => array_values(array_map(fn (ActivityType $type): array => [
                'key' => $type->key(),
                'label' => $type->label(),
                'icon' => $type->icon(),
                'group' => $type->group(),
                'description' => $mode === CourseMode::Edit ? $type->description() : '',
            ], $types->all())),
            'mode' => $mode,
            'canEdit' => $canEdit,
            'seesHidden' => $seesHidden,
        ]);
    }

    public function create(): Response
    {
        $reach = $this->user->reach(Ability::CreateCourses);
        abort_if($reach->isNowhere(), 403);

        return Inertia::render('Courses::CourseCreate', [
            'units' => $this->orgUnits->options($reach),
            'terms' => $this->describeTerm->options(),
            'today' => $this->dates->today(),
            'sectionsInTerm' => config()->integer('courses.sections_in_term'),
            'sectionsWithoutTerm' => config()->integer('courses.sections_without_term'),
        ]);
    }

    /**
     * Teachers for a course that doesn't exist yet.
     */
    public function teachers(Request $request, PeopleSearch $people): JsonResponse
    {
        abort_if($this->user->reach(Ability::CreateCourses)->isNowhere(), 403);

        return response()->json($people->find($request->string('search')->value()));
    }

    public function store(NewCourseData $form, CreateCourse $createCourse): RedirectResponse
    {
        $this->user->authorize(Ability::CreateCourses, $form->settings->orgUnitId);

        $id = $createCourse->handle($form, $this->user->id());
        Inertia::flash('toast', __('courses.created'));

        return to_route('courses.show', $id);
    }

    public function edit(int $course): Response
    {
        $visit = $this->visits->openFor(Ability::EditCourseSettings, $course, $this->user->id());
        $found = $visit->course;
        $asStaff = $this->user->can(Ability::CreateCourses, $found->org_unit_id);

        return Inertia::render('Courses::CourseSettings', [
            'course' => $this->header->of($visit->access),
            'settings' => [
                'title' => $found->title,
                'altTitle' => $found->alt_title,
                'code' => $found->code,
                'orgUnitId' => $found->org_unit_id,
                'termId' => $found->term_id,
                'summary' => $found->summary,
                'startsOn' => $this->dates->day($found->starts_at),
                'endsOn' => $found->ends_at === null ? null : $this->dates->day($found->ends_at),
                'isVisible' => $found->is_visible,
                'showWeekDates' => $found->show_week_dates,
                'hiddenSections' => $found->hidden_sections,
            ],
            'units' => $asStaff
                ? $this->orgUnits->options($this->user->reach(Ability::CreateCourses))
                : array_values($this->orgUnits->findMany([$found->org_unit_id])),
            'terms' => $this->describeTerm->options(),
            'canPlace' => $asStaff,
            'canArchive' => $visit->access->can(Ability::ArchiveCourses),
        ]);
    }

    public function update(int $course, CourseSettingsData $form, UpdateCourse $updateCourse): RedirectResponse
    {
        $visit = $this->visits->openFor(Ability::EditCourseSettings, $course, $this->user->id());
        $asStaff = $this->user->can(Ability::CreateCourses, $visit->course->org_unit_id);

        if ($asStaff && $form->orgUnitId !== $visit->course->org_unit_id) {
            $this->user->authorize(Ability::CreateCourses, $form->orgUnitId);
        }

        $updateCourse->handle($visit->course, $form, $asStaff);
        Inertia::flash('toast', __('courses.saved'));

        return to_route('courses.show', $course);
    }

    public function archive(int $course, Request $request, SetCourseArchived $setArchived): RedirectResponse
    {
        $this->visits->openFor(Ability::ArchiveCourses, $course, $this->user->id());

        $archived = $request->boolean('archived');
        $setArchived->handle($course, $archived);
        Inertia::flash('toast', $archived ? __('courses.archived') : __('courses.unarchived'));

        return to_route('courses.show', $course);
    }

    public function destroy(int $course, DeleteCourse $deleteCourse): RedirectResponse
    {
        $this->visits->openFor(Ability::ArchiveCourses, $course, $this->user->id());

        $deleteCourse->handle($course, $this->user->id());
        Inertia::flash('toast', __('courses.deleted'));

        return to_route('courses.all');
    }

    public function restore(int $course, RestoreCourse $restoreCourse): RedirectResponse
    {
        $found = Course::query()->whereNotNull('deleted_at')->findOrFail($course);
        $this->user->authorize(Ability::ArchiveCourses, $found->org_unit_id);

        $restoreCourse->handle($course);
        Inertia::flash('toast', __('courses.restored'));

        return to_route('courses.show', $course);
    }
}
