<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Data\QuestionChangeData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Events\QuizRegraded;
use Modules\Quizzes\Jobs\RunCheckRegrade;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\MarkCorrection;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\Models\Regrade;
use Modules\Quizzes\Services\AttemptTotals;
use Modules\Quizzes\Services\MarkingGate;
use Modules\Quizzes\Services\MarkingRules;
use Modules\Quizzes\Services\PlanRegrade;
use Modules\Quizzes\Services\QuizMarks;
use Modules\Quizzes\Services\RegradePlan;
use Modules\Quizzes\Services\RegradeResults;
use Modules\Quizzes\Services\StudentChange;

/**
 * Changes the marks of a quiz after a teacher has confirmed the numbers.
 *
 * Everything happens in one transaction, down to the gradebook: a crash leaves no half of a class with new marks, and
 * doing it again finishes it. Doing it again after that changes nothing. Attempts in progress are not touched. They are
 * marked by the new rules when they are handed in.
 */
final readonly class ApplyRegrade
{
    /** After this, a teacher has to look at the numbers again. */
    private const int HOURS_VALID = 1;

    public function __construct(
        private MarkingGate $gate,
        private PlanRegrade $plan,
        private RegradeResults $results,
        private AttemptTotals $totals,
        private QuizMarks $marks,
    ) {}

    public function handle(int $regradeId): void
    {
        $quizId = Regrade::query()->whereKey($regradeId)->value('quiz_id');

        // Somebody deleted the quiz.
        if (! is_int($quizId)) {
            return;
        }

        DB::transaction(function () use ($regradeId, $quizId): void {
            $this->gate->close($quizId);
            // Students can still start: they need only the key of this row.
            $quiz = Quiz::query()->lock('for no key update')->findOrFail($quizId);
            $regrade = Regrade::query()->inStatus(RegradeStatus::Applying)->lockForUpdate()->find($regradeId);

            if ($regrade === null) {
                return;
            }

            if ($regrade->basis !== $this->plan->basis($quiz) || $regrade->checked_at?->isBefore(CarbonImmutable::now()->subHours(self::HOURS_VALID)) !== false) {
                $regrade->update(['status' => RegradeStatus::Checking, 'was_outdated' => true, 'confirmed_by' => null]);
                dispatch(new RunCheckRegrade($regrade->id))->afterCommit();

                return;
            }

            // Whoever marks one of these by hand waits, and sees the new mark then.
            Attempt::query()->ofQuiz($quizId)->whereIn('state', [AttemptState::NeedsGrading, AttemptState::Graded])
                ->orderBy('id')->lock('for no key update')->toBase()->pluck('id');

            $plan = $this->plan->of($quiz, array_map(QuestionChangeData::from(...), $regrade->changes));
            $this->apply($quiz, $regrade, $plan);
        });
    }

    private function apply(Quiz $quiz, Regrade $regrade, RegradePlan $plan): void
    {
        $this->keepRules($quiz->id, $regrade->id, $plan->rules);
        $quiz->update(['sum_marks' => $plan->sumMarks]);
        $plan->answers->write($regrade);

        $students = array_map(fn (StudentChange $student): int => $student->userId, $plan->students);
        $students = array_values(array_unique([...$this->totals->refreshQuiz($quiz->id), ...$students]));

        $this->results->replace($regrade, $plan);
        $regrade->update(['status' => RegradeStatus::Applied, 'summary' => $plan->summary->toArray(), 'applied_at' => now()]);

        // Last, because it locks the gradebook of the course.
        $this->marks->send($quiz, $students, 'quiz_regrade', $regrade->confirmed_by);

        $told = array_values(array_filter($plan->students, fn (StudentChange $student): bool => $student->wasSeen && ! $student->isKept));

        if ($told !== []) {
            event(new QuizRegraded($quiz->course_id, $quiz->id, $regrade->id, array_map(fn (StudentChange $student): int => $student->userId, $told)));
        }
    }

    /**
     * Rules that stay the same keep the regrade that made them.
     */
    private function keepRules(int $quizId, int $regradeId, MarkingRules $rules): void
    {
        $rows = [];

        foreach ($rules->byVersion as $versionId => $rule) {
            $rows[] = [
                'quiz_id' => $quizId,
                'question_version_id' => $versionId,
                'graded_version_id' => $rule->gradedVersionId,
                'correction' => $rule->correction->value,
                'regrade_id' => $regradeId,
            ];
        }

        $corrections = MarkCorrection::query()->where('quiz_id', $quizId);
        $corrections->clone()->whereNotIn('question_version_id', array_keys($rules->byVersion))->delete();
        DB::statement(<<<'SQL'
            INSERT INTO quiz_corrections AS rule (quiz_id, question_version_id, graded_version_id, correction, regrade_id)
            SELECT * FROM jsonb_to_recordset(?::jsonb) AS row (quiz_id bigint, question_version_id bigint, graded_version_id bigint, correction text, regrade_id bigint)
            ON CONFLICT (quiz_id, question_version_id) DO UPDATE
            SET graded_version_id = excluded.graded_version_id, correction = excluded.correction, regrade_id = excluded.regrade_id
            WHERE (rule.graded_version_id, rule.correction) IS DISTINCT FROM (excluded.graded_version_id, excluded.correction)
        SQL, [json_encode($rows, JSON_THROW_ON_ERROR)]);

        $slots = QuizSlot::query()->where('quiz_id', $quizId);
        $slots->clone()->whereNotIn('id', $rules->uncountedSlotIds)->update(['is_counted' => true]);
        $slots->clone()->whereIn('id', $rules->uncountedSlotIds)->update(['is_counted' => false]);
    }
}
