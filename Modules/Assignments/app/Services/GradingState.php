<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Enums\GradingStatus;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;

/**
 * Where one student's work stands. The read model GradingQueue decides the same in SQL.
 */
final readonly class GradingState
{
    public function of(Assignment $assignment, ?AssignmentSubmission $submission, bool $hasPoints): GradingStatus
    {
        $grade = $submission?->grade;
        $isGraded = $grade instanceof AssignmentGrade && ($hasPoints ? $grade->points !== null : $grade->graded_at !== null);
        $isWaiting = $assignment->collectsWork()
            ? $submission?->isSubmitted() === true && (! $isGraded || $submission->submitted_at > $grade->graded_at)
            : ! $isGraded;

        return match (true) {
            $isWaiting => GradingStatus::NeedsGrading,
            $isGraded => GradingStatus::Graded,
            $submission?->status === SubmissionStatus::Draft => GradingStatus::Draft,
            default => GradingStatus::NotSubmitted,
        };
    }
}
