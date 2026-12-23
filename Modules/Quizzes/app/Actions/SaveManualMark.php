<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Quizzes\Data\MarkFormData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\MarkChangeKind;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\MarkChange;
use Modules\Quizzes\Services\AttemptTotals;

/**
 * Marks an answer by hand, also one that was marked automatically.
 */
final readonly class SaveManualMark
{
    public function __construct(private AttemptTotals $totals) {}

    /**
     * @throws ValidationException when the mark is too high, or someone else marked the answer meanwhile
     */
    public function handle(int $attemptId, int $position, MarkFormData $form, int $userId): void
    {
        DB::transaction(function () use ($attemptId, $position, $form, $userId): void {
            $attempt = Attempt::query()->whereIn('state', [AttemptState::NeedsGrading, AttemptState::Graded])->lockForUpdate()->findOrFail($attemptId);
            $question = AttemptQuestion::query()->at($attemptId, $position)->firstOrFail();
            $mark = $form->mark === null ? null : (float) $form->mark;

            if ($question->grading_revision !== $form->revision) {
                throw ValidationException::withMessages(['mark' => __('quizzes.grading.changed')]);
            }

            if ($mark !== null && $mark > $question->max_mark) {
                throw ValidationException::withMessages(['mark' => __('quizzes.grading.too_high', ['max' => (string) $question->max_mark])]);
            }

            AttemptQuestion::query()->at($attemptId, $position)->update([
                'manual_mark' => $mark,
                'manual_comment' => $form->comment,
                'needs_grading' => $mark === null && $question->auto_mark === null,
                'grading_revision' => $question->grading_revision + 1,
                'updated_at' => now(),
            ]);
            MarkChange::query()->insert([
                'attempt_id' => $attemptId,
                'position' => $position,
                'question_version_id' => $question->question_version_id,
                'actor_id' => $userId,
                'kind' => $mark === null && $question->manual_mark !== null ? MarkChangeKind::OverrideCleared : MarkChangeKind::Manual,
                'old_mark' => $question->mark(),
                'new_mark' => $mark ?? $question->auto_mark,
                'comment' => $form->comment,
            ]);
            $this->totals->refresh($attempt);
        });
    }
}
