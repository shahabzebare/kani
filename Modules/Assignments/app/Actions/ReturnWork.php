<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Events\WorkReturned;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Services\SubmissionWindow;

/**
 * Turns submitted work back into drafts, so that students can correct it. Grades stay.
 */
final readonly class ReturnWork
{
    public function __construct(private SubmissionWindow $window) {}

    /**
     * @param  list<int>  $studentIds
     * @return int how many were submitted and are drafts now
     *
     * @throws ValidationException
     */
    public function handle(Assignment $assignment, array $studentIds): int
    {
        // After the cut-off nobody could submit again, and the work would look as if it was never handed in.
        throw_if($this->window->hasClosed($assignment), ValidationException::withMessages(['studentIds' => __('assignments.return.closed')]));
        throw_unless($assignment->require_submit, ValidationException::withMessages(['studentIds' => __('assignments.return.not_needed')]));

        return DB::transaction(function () use ($assignment, $studentIds): int {
            $returned = [];

            foreach (AssignmentSubmission::query()->latestOf($assignment->id, $studentIds)->where('status', SubmissionStatus::Submitted)->lockForUpdate()->get() as $submission) {
                $returned[] = $submission->student_id;
            }

            AssignmentSubmission::query()->latestOf($assignment->id, $returned)->increment('version', 1, ['status' => SubmissionStatus::Draft]);

            if ($returned !== []) {
                event(new WorkReturned($assignment->course_id, $assignment->id, $returned));
            }

            return count($returned);
        });
    }
}
