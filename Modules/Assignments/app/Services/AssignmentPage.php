<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\GradeData;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\ReadModels\GradingQueue;
use Modules\Courses\Contracts\ContentFiles;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Enums\FilePurpose;
use Modules\Users\Enums\Ability;

/**
 * What the page of an assignment shows: to a student their own work, to a grader how far the class is.
 */
final readonly class AssignmentPage
{
    public function __construct(
        private ContentFiles $contentFiles,
        private DescribeAssignment $describe,
        private Gradebook $gradebook,
        private GradingQueue $queue,
        private SubmissionWindow $window,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function props(OpenAssignment $open, int $userId): array
    {
        $assignment = $this->describe->assignment($open, $this->describe->policy($open));
        $showsInstructions = $open->course->can(Ability::ViewSubmissions) || $this->window->showsInstructions($open->assignment);

        return [
            'assignment' => $assignment,
            // False until the opening time, when the teacher wants it so.
            'showsInstructions' => $showsInstructions,
            'instructions' => $showsInstructions ? $open->assignment->instructions : null,
            'files' => $showsInstructions ? $this->contentFiles->ofItems([$open->item->id], FilePurpose::Attachment)[$open->item->id] : [],
            'editUrl' => $open->course->can(Ability::EditCourseContent) ? route('assignments.edit', $open->item->id, false) : null,
            'own' => $open->course->role === CourseRole::Student ? $this->own($open, $userId, $assignment->gradesAreFinal) : null,
            'grading' => $open->course->can(Ability::ViewSubmissions) ? [
                'counts' => $this->queue->counts($open->assignment, $assignment->maxPoints !== null),
                'url' => route('assignments.submissions.index', $open->item->id, false),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function own(OpenAssignment $open, int $studentId, bool $gradesAreFinal): array
    {
        $assignment = $open->assignment;
        $submission = AssignmentSubmission::query()->latestOf($assignment->id, [$studentId])->with('grade')->first();
        $isLocked = AssignmentParticipantState::query()->isLocked($assignment->id, $studentId);
        $refusal = match (true) {
            ! $open->course->can(Ability::SubmitAssignments) => __('assignments.refused.archived'),
            $gradesAreFinal => __('assignments.refused.grades_final'),
            default => $this->window->refusal($assignment, $submission, $isLocked),
        };

        return [
            'submission' => $submission instanceof AssignmentSubmission ? $this->describe->submission($assignment, $submission) : null,
            'grade' => $this->visibleGrade($submission),
            // Why the student can't change the work now. Null when they can.
            'refusal' => $refusal,
            'statement' => __('assignments.statement'),
            'action' => route('assignments.submission.update', $assignment->id, false),
        ];
    }

    private function visibleGrade(?AssignmentSubmission $submission): ?GradeData
    {
        $grade = $submission?->grade;

        return $grade instanceof AssignmentGrade && $grade->released_at !== null && $this->gradebook->shows($grade->assignment_id, $grade->student_id)
            ? $this->describe->grade($grade)
            : null;
    }
}
