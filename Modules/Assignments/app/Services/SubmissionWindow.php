<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Carbon\CarbonImmutable;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentSubmission;

/**
 * When a student may work on a submission, and when it counts as late. The only place that reads an assignment's dates.
 *
 * For one student, pass the assignment that StudentDates gives. It has the dates of their extension.
 */
final readonly class SubmissionWindow
{
    public function hasOpened(Assignment $assignment): bool
    {
        return $assignment->opens_at === null || $assignment->opens_at <= now();
    }

    public function hasClosed(Assignment $assignment): bool
    {
        return $assignment->cutoff_at !== null && $assignment->cutoff_at < now();
    }

    /**
     * Why the student can't change the submission now, translated, or null when they can.
     */
    public function refusal(Assignment $assignment, ?AssignmentSubmission $submission, bool $isLocked): ?string
    {
        $reason = match (true) {
            ! $assignment->collectsWork() => 'offline',
            $isLocked => 'locked',
            ! $this->hasOpened($assignment) => 'not_open',
            $this->hasClosed($assignment) => 'closed',
            $assignment->require_submit && $submission?->isSubmitted() === true => 'submitted',
            default => null,
        };

        if ($reason === null) {
            return null;
        }

        return __("assignments.refused.{$reason}");
    }

    /**
     * 0 when it was on time. Work handed in at the very second of the deadline is on time.
     */
    public function lateBy(Assignment $assignment, ?CarbonImmutable $submittedAt): int
    {
        if ($assignment->due_at === null || ! $submittedAt instanceof CarbonImmutable) {
            return 0;
        }

        return max(0, $submittedAt->getTimestamp() - $assignment->due_at->getTimestamp());
    }

    /**
     * Whether someone who can't see submissions may read the instructions already.
     */
    public function showsInstructions(Assignment $assignment): bool
    {
        return $assignment->always_show_instructions || $this->hasOpened($assignment);
    }
}
