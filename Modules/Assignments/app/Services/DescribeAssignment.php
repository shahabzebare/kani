<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\AssignmentData;
use Modules\Assignments\Data\GradeData;
use Modules\Assignments\Data\SubmissionData;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Users\Contracts\UserDirectory;

/**
 * Turns assignments, submissions and grades into what the pages show.
 */
final readonly class DescribeAssignment
{
    public function __construct(
        private Gradebook $gradebook,
        private LateRules $lateRules,
        private SubmissionWindow $window,
        private SubmissionFiles $submissionFiles,
        private FeedbackFiles $feedbackFiles,
        private ReceiptCode $receipts,
        private UserDirectory $users,
    ) {}

    public function assignment(OpenAssignment $open): AssignmentData
    {
        $assignment = $open->assignment;
        $policy = $this->policy($open);

        return new AssignmentData(
            id: $assignment->id,
            title: $open->item->title,
            isVisible: $open->item->isVisible,
            opensAt: $assignment->opens_at,
            dueAt: $assignment->due_at,
            cutoffAt: $assignment->cutoff_at,
            acceptsFiles: $assignment->accepts_files,
            acceptsText: $assignment->accepts_text,
            maxFiles: $assignment->max_files,
            maxFileBytes: $assignment->max_file_bytes,
            allowedExtensions: $assignment->allowed_extensions,
            wordLimit: $assignment->word_limit,
            requireSubmit: $assignment->require_submit,
            requireStatement: $assignment->require_statement,
            maxPoints: $this->gradebook->maxPoints($assignment->id),
            lateRules: $policy instanceof LatePenaltyPolicy ? $this->lateRules->describe($policy) : null,
        );
    }

    public function policy(OpenAssignment $open): ?LatePenaltyPolicy
    {
        return $open->assignment->late_penalty_enabled
            ? $this->lateRules->nearest($open->course->orgUnitId, $open->course->courseId, $open->assignment->id)
            : null;
    }

    public function submission(Assignment $assignment, AssignmentSubmission $submission): SubmissionData
    {
        return new SubmissionData(
            status: $submission->status,
            version: $submission->version,
            text: $submission->online_text,
            wordCount: $submission->word_count,
            files: $this->submissionFiles->of($submission->id),
            submittedAt: $submission->submitted_at,
            lateBySeconds: $submission->isSubmitted() ? $this->window->lateBy($assignment, $submission->submitted_at) : 0,
            receiptCode: $this->receipts->of($submission),
            savedAt: $submission->updated_at,
        );
    }

    public function grade(AssignmentGrade $grade): GradeData
    {
        $grader = $grade->graded_by;

        return new GradeData(
            version: $grade->version,
            points: $grade->points,
            penaltyPercent: $grade->penalty_percent,
            penaltyPoints: $grade->penalty_points,
            lateBySeconds: $grade->late_by_seconds ?? 0,
            finalPoints: $grade->final_points,
            feedback: $grade->feedback_html,
            files: $this->feedbackFiles->of($grade->id),
            gradedBy: $grader === null ? null : ($this->users->findMany([$grader])[$grader]->name ?? null),
            gradedAt: $grade->graded_at,
            releasedAt: $grade->released_at,
        );
    }
}
