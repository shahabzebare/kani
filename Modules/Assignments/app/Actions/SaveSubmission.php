<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Assignments\Data\SubmissionFormData;
use Modules\Assignments\Enums\NotifyGraders;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Assignments\Events\WorkSubmitted;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentParticipantState;
use Modules\Assignments\Models\AssignmentSubmission;
use Modules\Assignments\Services\Gradebook;
use Modules\Assignments\Services\ReceiptCode;
use Modules\Assignments\Services\SubmissionFiles;
use Modules\Assignments\Services\SubmissionWindow;
use Modules\Assignments\Services\WordCounter;
use Modules\Core\Contracts\RichText;

/**
 * Keeps a student's draft, or hands the work in.
 */
final readonly class SaveSubmission
{
    public function __construct(
        private SubmissionWindow $window,
        private SubmissionFiles $files,
        private RichText $richText,
        private WordCounter $words,
        private ReceiptCode $receipts,
        private Gradebook $gradebook,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Assignment $assignment, int $studentId, SubmissionFormData $form): AssignmentSubmission
    {
        $submits = $form->submit || ! $assignment->require_submit;

        return DB::transaction(function () use ($assignment, $studentId, $form, $submits): AssignmentSubmission {
            $submission = AssignmentSubmission::query()->lockedFor($assignment->id, $studentId);

            $this->assertOpen($assignment, $submission);
            $this->assertCurrent($submission, $form);

            $text = $assignment->accepts_text ? $this->richText->clean($form->text) : null;
            $words = $this->words->count($text);
            $fileCount = $this->files->sync($assignment, $submission, $assignment->accepts_files ? $form->fileIds : [], $studentId);

            $this->assertComplete($assignment, $form, $submits, $words, $fileCount);

            $submission->update([
                'online_text' => $text,
                'word_count' => $assignment->accepts_text ? $words : null,
                'version' => $submission->version + 1,
                'first_saved_at' => $submission->first_saved_at ?? now(),
                'status' => $submits ? SubmissionStatus::Submitted : SubmissionStatus::Draft,
                ...($submits ? $this->receipt($assignment, $studentId) : []),
            ]);

            if ($submits) {
                $this->announce($assignment, $submission);
            }

            return $submission;
        });
    }

    private function assertOpen(Assignment $assignment, AssignmentSubmission $submission): void
    {
        $isLocked = AssignmentParticipantState::query()->isLocked($assignment->id, $submission->student_id);
        $refusal = $this->window->refusal($assignment, $submission, $isLocked);

        throw_if($refusal !== null, ValidationException::withMessages(['submission' => $refusal ?? '']));
        throw_if($this->gradebook->isLocked($assignment->id), ValidationException::withMessages(['submission' => __('assignments.refused.grades_final')]));
    }

    /**
     * Another device, or the teacher, may have changed the work since the page was opened.
     */
    private function assertCurrent(AssignmentSubmission $submission, SubmissionFormData $form): void
    {
        throw_if($submission->version !== $form->version, ValidationException::withMessages(['submission' => __('assignments.refused.changed_elsewhere')]));
    }

    private function assertComplete(Assignment $assignment, SubmissionFormData $form, bool $submits, int $words, int $fileCount): void
    {
        $limit = $assignment->word_limit;

        $errors = array_filter([
            'submission' => $words === 0 && $fileCount === 0 ? __('assignments.refused.empty') : '',
            // A draft may be too long. Losing what someone typed is worse than telling them later.
            'text' => $submits && $limit !== null && $words > $limit
                ? __('assignments.refused.too_long', ['words' => (string) $words, 'over' => (string) ($words - $limit), 'limit' => (string) $limit])
                : '',
            'acceptStatement' => $submits && $assignment->require_statement && ! $form->acceptStatement ? __('assignments.refused.statement') : '',
        ], fn (string $text): bool => $text !== '');

        throw_if($errors !== [], ValidationException::withMessages($errors));
    }

    /**
     * Records when, by whom and under which statement, word for word.
     *
     * @return array<string, mixed>
     */
    private function receipt(Assignment $assignment, int $studentId): array
    {
        return [
            'submitted_at' => now(),
            'submitted_by' => $studentId,
            ...($assignment->require_statement ? [
                'statement_accepted_at' => now(),
                'statement_locale' => app()->getLocale(),
                'statement_sha256' => '\x'.hash('sha256', __('assignments.statement')),
            ] : []),
        ];
    }

    private function announce(Assignment $assignment, AssignmentSubmission $submission): void
    {
        $lateBy = $this->window->lateBy($assignment, $submission->submitted_at);

        event(new WorkSubmitted($assignment->course_id, $assignment->id, $submission->student_id, $submission->id, now()->toImmutable(), $lateBy, (string) $this->receipts->of($submission), $assignment->notify_graders === NotifyGraders::All || ($assignment->notify_graders === NotifyGraders::Late && $lateBy > 0)));
    }
}
