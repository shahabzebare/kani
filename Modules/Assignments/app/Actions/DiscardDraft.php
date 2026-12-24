<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Services\SubmissionFiles;
use Modules\Assignments\Services\SubmissionWindow;

/**
 * Empties a student's own draft. Work that is handed in stays.
 */
final readonly class DiscardDraft
{
    public function __construct(
        private SubmissionWindow $window,
        private SubmissionFiles $files,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Assignment $assignment, int $studentId): void
    {
        DB::transaction(function () use ($assignment, $studentId): void {
            $submission = AssignmentSubmission::query()->lockedFor($assignment->id, $studentId);
            $isLocked = AssignmentParticipantState::query()->isLocked($assignment->id, $studentId);

            throw_if($submission->isSubmitted(), ValidationException::withMessages(['submission' => __('assignments.refused.submitted')]));

            $refusal = $this->window->refusal($assignment, $submission, $isLocked);
            throw_if($refusal !== null, ValidationException::withMessages(['submission' => $refusal ?? '']));

            $this->files->sync($assignment, $submission, [], $studentId);

            $submission->update([
                'status' => SubmissionStatus::New,
                'online_text' => null,
                'word_count' => null,
                'version' => $submission->version + 1,
            ]);
        });
    }
}
