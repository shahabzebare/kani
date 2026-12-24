<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\LateDecision;
use Modules\Quizzes\Enums\MarkChangeKind;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\LateAnswer;
use Modules\Quizzes\Models\MarkChange;
use Modules\Quizzes\Services\AttemptTotals;
use Modules\Quizzes\Services\AutoMarks;

/**
 * Lets an answer count that arrived after the deadline, or not.
 */
final readonly class DecideLateAnswer
{
    public function __construct(
        private AutoMarks $marks,
        private AttemptTotals $totals,
    ) {}

    public function handle(int $lateAnswerId, bool $accept, int $userId): void
    {
        DB::transaction(function () use ($lateAnswerId, $accept, $userId): void {
            $late = LateAnswer::query()->pending()->lockForUpdate()->findOrFail($lateAnswerId);
            $attempt = Attempt::query()->whereIn('state', [AttemptState::NeedsGrading, AttemptState::Graded])->lockForUpdate()->findOrFail($late->attempt_id);

            $late->update(['decision' => $accept ? LateDecision::Accepted : LateDecision::Rejected, 'decided_by' => $userId, 'decided_at' => now()]);

            if (! $accept) {
                return;
            }

            $find = fn (): AttemptQuestion => AttemptQuestion::query()->at($attempt->id, $late->position)->firstOrFail();
            $before = $find();
            // A mark that a person gave was for the old answer.
            AttemptQuestion::query()->at($attempt->id, $late->position)->update([
                'response' => json_encode($late->response, JSON_THROW_ON_ERROR), 'answered' => true, 'manual_mark' => null,
                'grading_revision' => $before->grading_revision + 1,
            ]);
            $this->marks->write($attempt->id, [$find()]);
            $after = $find();

            MarkChange::query()->insert([
                'attempt_id' => $attempt->id,
                'position' => $late->position,
                'question_version_id' => $after->question_version_id,
                'actor_id' => $userId,
                'kind' => MarkChangeKind::LateAccepted,
                'old_mark' => $before->mark(),
                'new_mark' => $after->mark(),
                'metadata' => json_encode(['old_response' => $before->response], JSON_THROW_ON_ERROR),
            ]);
            $this->totals->refresh($attempt);
        });
    }
}
