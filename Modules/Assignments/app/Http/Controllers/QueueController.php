<?php

declare(strict_types=1);

namespace Modules\Assignments\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Assignments\Actions\ReleaseGrades;
use Modules\Assignments\Actions\ReturnWork;
use Modules\Assignments\Actions\SaveQuickGrades;
use Modules\Assignments\Actions\SetSubmissionsLocked;
use Modules\Assignments\Data\ChosenStudentsData;
use Modules\Assignments\Data\QueueFilterData;
use Modules\Assignments\Data\QuickGradeData;
use Modules\Assignments\Data\QuickGradesData;
use Modules\Assignments\Data\ReleaseFormData;
use Modules\Assignments\ReadModels\GradingQueue;
use Modules\Assignments\Services\DescribeAssignment;
use Modules\Assignments\Services\OpenAssignment;
use Modules\Assignments\Services\OpenAssignments;
use Modules\Assignments\Services\QueueList;
use Modules\Assignments\Services\SubmissionArchive;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\PageLinksData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The students of an assignment and what a teacher does with several of them at once.
 */
final readonly class QueueController
{
    public function __construct(
        private CurrentUser $user,
        private OpenAssignments $assignments,
        private CourseGroups $groups,
    ) {}

    public function index(int $item, QueueFilterData $filter, QueueList $list, GradingQueue $queue, DescribeAssignment $describe, CourseHeader $header): Response
    {
        $open = $this->assignments->openFor(Ability::ViewSubmissions, $item);
        $assignment = $describe->assignment($open, $describe->policy($open));
        $hasPoints = $assignment->maxPoints !== null;
        $choice = $this->groups->choose($open->course, $this->user->id(), $filter->group);
        $page = $list->page($open, $hasPoints, $filter, $choice->userIds);

        return Inertia::render('Assignments::Queue', [
            'course' => $header->of($open->course),
            'assignment' => $assignment,
            'counts' => $queue->counts($open->assignment, $hasPoints, $choice->userIds),
            'rows' => $page['rows'],
            'pages' => new PageLinksData($filter->page, QueueList::PER_PAGE, $page['total']),
            'filter' => ['filter' => $filter->filter, 'sort' => $filter->sort, 'search' => $filter->search, 'group' => $choice->picker->selected],
            'groups' => $choice->picker,
            'canGrade' => $open->course->can(Ability::GradeAssignments),
            'canRelease' => $open->course->can(Ability::ReleaseGrades),
            'editUrl' => $open->course->can(Ability::EditCourseContent) ? route('assignments.edit', $item, false) : null,
        ]);
    }

    /**
     * Saves the boxes of the table. What can't be saved comes back as an error under "rows.{student id}".
     */
    public function grade(int $item, QuickGradesData $form, SaveQuickGrades $saveQuickGrades): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::GradeAssignments, $item);
        $students = $this->chosen($open, array_map(fn (QuickGradeData $row): int => $row->studentId, $form->rows));
        $rows = array_values(array_filter($form->rows, fn (QuickGradeData $row): bool => in_array($row->studentId, $students, true)));

        $problems = $saveQuickGrades->handle($open->assignment, $rows, $this->user->id());
        Inertia::flash('toast', __('assignments.grading.saved_count', ['count' => (string) (count($rows) - count($problems))]));

        $errors = [];

        foreach ($problems as $studentId => $problem) {
            $errors["rows.{$studentId}"] = $problem;
        }

        return back()->withErrors($errors);
    }

    public function release(int $item, ReleaseFormData $form, ReleaseGrades $releaseGrades): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::ReleaseGrades, $item);
        $count = $releaseGrades->handle($open->assignment, $form->studentIds ?? $this->groups->limitTo($open->course, $this->user->id(), $form->group), $this->user->id());

        return $this->done('assignments.grading.released_count', $count);
    }

    public function lock(int $item, ChosenStudentsData $form, SetSubmissionsLocked $setSubmissionsLocked): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::GradeAssignments, $item);
        $students = $this->chosen($open, $form->studentIds);
        $setSubmissionsLocked->handle($item, $students, true, $this->user->id());

        return $this->done('assignments.grading.locked_count', count($students));
    }

    public function unlock(int $item, ChosenStudentsData $form, SetSubmissionsLocked $setSubmissionsLocked): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::GradeAssignments, $item);
        $students = $this->chosen($open, $form->studentIds);
        $setSubmissionsLocked->handle($item, $students, false, $this->user->id());

        return $this->done('assignments.grading.unlocked_count', count($students));
    }

    public function return(int $item, ChosenStudentsData $form, ReturnWork $returnWork): RedirectResponse
    {
        $open = $this->assignments->openFor(Ability::GradeAssignments, $item);

        return $this->done('assignments.grading.returned_count', $returnWork->handle($open->assignment, $this->chosen($open, $form->studentIds)));
    }

    public function download(int $item, QueueFilterData $filter, SubmissionArchive $archive): StreamedResponse
    {
        $open = $this->assignments->openFor(Ability::ViewSubmissions, $item);

        return $archive->download($open, $this->groups->limitTo($open->course, $this->user->id(), $filter->group));
    }

    /**
     * @param  list<int>  $userIds
     * @return list<int>
     */
    private function chosen(OpenAssignment $open, array $userIds): array
    {
        return $this->assignments->studentsAmong($open, $userIds);
    }

    private function done(string $text, int $count): RedirectResponse
    {
        Inertia::flash('toast', __($text, ['count' => (string) $count]));

        return back();
    }
}
