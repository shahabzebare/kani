<?php

declare(strict_types=1);

namespace Modules\Assignments\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Assignments\Actions\SaveGrade;
use Modules\Assignments\Data\GradeFormData;
use Modules\Assignments\Data\QueueFilterData;
use Modules\Assignments\Services\Gradebook;
use Modules\Assignments\Services\GradeFeedback;
use Modules\Assignments\Services\GraderPage;
use Modules\Assignments\Services\OpenAssignments;
use Modules\Assignments\Services\QueueList;
use Modules\Assignments\Services\ReadPoints;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * One student's work, next to the form that grades it.
 */
final readonly class GradingController
{
    public function __construct(
        private CurrentUser $user,
        private OpenAssignments $assignments,
    ) {}

    public function show(int $item, int $student, QueueFilterData $filter, GraderPage $page, CourseHeader $header): Response
    {
        $open = $this->assignments->openFor(Ability::ViewSubmissions, $item);
        $this->assignments->assertStudent($open, $student);

        return Inertia::render('Assignments::Grader', [
            'course' => $header->of($open->course),
            ...$page->props($this->assignments->asStudent($open, $student), $student, $filter),
        ]);
    }

    public function update(int $item, int $student, GradeFormData $form, QueueFilterData $filter, ReadPoints $readPoints, SaveGrade $saveGrade, Gradebook $gradebook, QueueList $list): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::GradeAssignments, $item);
        $this->assignments->assertStudent($open, $student);
        $maxPoints = $gradebook->maxPoints($item);
        // Asked first, because this student may leave a list such as "Needs grading" with this grade.
        $next = $form->next ? $list->around($open, $maxPoints !== null, $filter, $student)['next'] : $student;

        $saveGrade->handle(
            $open->assignment,
            $student,
            $form->version,
            $readPoints->read($form->points, $maxPoints),
            new GradeFeedback($form->feedback, $form->fileIds),
            $form->notify,
            $this->user->id(),
        );
        Inertia::flash('toast', __('assignments.grading.saved'));

        return $next === null
            ? to_route('assignments.submissions.index', [$item, ...$filter->toQuery()])
            : to_route('assignments.submissions.show', [$item, $next, ...$filter->toQuery()]);
    }
}
