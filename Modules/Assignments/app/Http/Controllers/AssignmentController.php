<?php

declare(strict_types=1);

namespace Modules\Assignments\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Assignments\Actions\SaveAssignment;
use Modules\Assignments\Data\AssignmentFormData;
use Modules\Assignments\Services\AssignmentForm;
use Modules\Assignments\Services\AssignmentPage;
use Modules\Assignments\Services\CourseAssignments;
use Modules\Assignments\Services\OpenAssignments;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class AssignmentController
{
    public function __construct(
        private CurrentUser $user,
        private CourseHeader $header,
        private OpenAssignments $assignments,
    ) {}

    /**
     * All assignments of a course, with what waits for a grade.
     */
    public function index(int $course, CourseAccess $access, CourseAssignments $list): Response
    {
        $found = $access->course($course, $this->user->id()) ?? throw new NotFoundHttpException;
        $found->authorize(Ability::ViewSubmissions);

        $page = max(1, request()->integer('page', 1));
        $shown = $list->page($course, $page);

        return Inertia::render('Assignments::Index', [
            'course' => $this->header->of($found),
            'assignments' => $shown['rows'],
            'pages' => new PageLinksData($page, CourseAssignments::PER_PAGE, $shown['total']),
            'lateRulesUrl' => $found->can(Ability::EditCourseSettings) ? route('late-rules.edit', ['course', $course], false) : null,
        ]);
    }

    public function show(int $item, AssignmentPage $page): Response
    {
        $open = $this->assignments->open($item);

        return Inertia::render('Assignments::Show', [
            'course' => $this->header->of($open->course),
            ...$page->props($open, $this->user->id()),
        ]);
    }

    public function create(int $section, AssignmentForm $form): Response
    {
        $course = $this->assignments->courseOfSection($section);

        return Inertia::render('Assignments::Form', [
            'course' => $this->header->of($course),
            ...$form->forNew($course, $section),
        ]);
    }

    public function store(int $section, AssignmentFormData $form, SaveAssignment $saveAssignment): RedirectResponse
    {
        $course = $this->assignments->courseOfSection($section);

        return $this->saved($saveAssignment->handle($form, $this->user->id(), $course->courseId, $section));
    }

    public function edit(int $item, AssignmentForm $form): Response
    {
        $open = $this->assignments->openFor(Ability::EditCourseContent, $item);

        return Inertia::render('Assignments::Form', [
            'course' => $this->header->of($open->course),
            ...$form->forExisting($open),
        ]);
    }

    public function update(int $item, AssignmentFormData $form, SaveAssignment $saveAssignment): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::EditCourseContent, $item);

        return $this->saved($saveAssignment->handle($form, $this->user->id(), $open->course->courseId, $open->item->sectionId, $open->assignment));
    }

    private function saved(int $itemId): RedirectResponse
    {
        Inertia::flash('toast', __('assignments.saved'));

        return to_route('assignments.show', $itemId);
    }
}
