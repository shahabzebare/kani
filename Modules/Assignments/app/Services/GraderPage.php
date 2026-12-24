<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\QueueFilterData;
use Modules\Assignments\Enums\GradeReleaseMode;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Files\Contracts\FileLibrary;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Enums\Ability;

/**
 * What the grader page shows about one student.
 */
final readonly class GraderPage
{
    public function __construct(
        private DescribeAssignment $describe,
        private FileLibrary $files,
        private Gradebook $gradebook,
        private GradingState $state,
        private LatePenalties $penalties,
        private QueueList $list,
        private UserDirectory $users,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function props(OpenAssignment $open, int $studentId, QueueFilterData $filter): array
    {
        $policy = $this->describe->policy($open);
        $assignment = $this->describe->assignment($open, $policy);
        $hasPoints = $assignment->maxPoints !== null;
        $submission = AssignmentSubmission::query()->latestOf($open->assignment->id, [$studentId])->with('grade')->first();
        $grade = $submission?->grade;
        $work = $submission instanceof AssignmentSubmission ? $this->describe->submission($open->assignment, $submission) : null;
        $person = $this->users->findMany([$studentId])[$studentId];
        $around = $this->list->around($open->assignment, $hasPoints, $filter, $studentId);
        $url = fn (string $route, ?int $student): ?string => $student === null ? null : route($route, [$open->item->id, $student, ...$filter->toQuery()], false);

        return [
            'assignment' => $assignment,
            'student' => [
                'id' => $studentId,
                'name' => $person->name,
                'initials' => $person->initials,
                'studentNumber' => $open->course->can(Ability::ViewMemberIdentity) ? $person->studentNumber : null,
            ],
            'status' => $this->state->of($open->assignment, $submission, $hasPoints),
            'submission' => $work,
            'grade' => $grade instanceof AssignmentGrade ? $this->describe->grade($grade) : null,
            // What a grade saved now would lose, so that the page can show the result while someone types.
            'penalty' => $this->penalties->for($work->lateBySeconds ?? 0, $assignment->maxPoints ?? 0.0, $policy),
            'isLocked' => AssignmentParticipantState::query()->isLocked($open->item->id, $studentId),
            // Set when a teacher replaced this grade in the gradebook.
            'overridePoints' => $this->gradebook->markOf($open->item->id, $studentId)?->overridePoints,
            'canGrade' => $open->course->can(Ability::GradeAssignments),
            'releasesAtOnce' => $open->assignment->grade_release_mode === GradeReleaseMode::Immediate,
            'notifies' => $open->assignment->notify_students_default,
            // The largest file that may go back to the student.
            'maxFileBytes' => $this->files->maxBytes(),
            'position' => $around['position'],
            'total' => $around['total'],
            'previousUrl' => $url('assignments.submissions.show', $around['previous']),
            'nextUrl' => $url('assignments.submissions.show', $around['next']),
            'queueUrl' => route('assignments.submissions.index', [$open->item->id, ...$filter->toQuery()], false),
            'action' => $url('assignments.submissions.update', $studentId),
        ];
    }
}
