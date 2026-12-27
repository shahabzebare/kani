<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Quizzes\Data\QuestionChangeData;
use Modules\Quizzes\Data\RegradeChoiceData;
use Modules\Quizzes\Data\RegradeFormData;
use Modules\Quizzes\Data\RegradeQuestionData;
use Modules\Quizzes\Enums\Correction;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Jobs\RunCheckRegrade;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\Models\Regrade;
use Modules\Quizzes\Services\UsedQuestions;

/**
 * Prepares a correction of the marks of a quiz. It changes no mark: a job works out the numbers, and a teacher has to
 * confirm them.
 */
final readonly class StartRegrade
{
    public function __construct(
        private UsedQuestions $questions,
        private QuestionBank $bank,
    ) {}

    /**
     * @return int the regrade's id
     *
     * @throws ValidationException when a question can't be corrected like this, or a regrade is being applied
     */
    public function handle(int $quizId, RegradeFormData $form, int $userId): int
    {
        return DB::transaction(function () use ($quizId, $form, $userId): int {
            Quiz::query()->lock('for no key update')->findOrFail($quizId);

            $changes = $this->changes($quizId, $form->changes);
            $open = Regrade::query()->openOf($quizId)->lockForUpdate()->first();

            if ($open?->status === RegradeStatus::Applying) {
                throw ValidationException::withMessages(['changes' => __('quizzes.regrade.busy')]);
            }

            $open?->update(['status' => RegradeStatus::Cancelled]);
            // From here on, nobody can edit the version that the numbers are about.
            $this->bank->markUsed(array_values(array_filter(array_map(fn (QuestionChangeData $change): ?int => $change->versionId, $changes))));

            $regrade = Regrade::query()->create([
                'quiz_id' => $quizId,
                'requested_by' => $userId,
                'status' => RegradeStatus::Checking,
                'reason' => mb_trim($form->reason),
                'changes' => array_map(fn (QuestionChangeData $change): array => $change->toArray(), $changes),
            ]);
            dispatch(new RunCheckRegrade($regrade->id))->afterCommit();

            return $regrade->id;
        });
    }

    /**
     * @param  list<RegradeChoiceData>  $choices
     * @return list<QuestionChangeData>
     */
    private function changes(int $quizId, array $choices): array
    {
        $used = $this->questions->of($quizId);
        $questions = array_column(array_filter($this->questions->describe($quizId, $used), fn (RegradeQuestionData $question): bool => $question->answers > 0), null, 'id');
        $changes = [];
        $chosen = [];

        foreach ($choices as $choice) {
            $question = $questions[$choice->questionId] ?? null;

            if ($question === null || ! in_array($choice->correction, $question->options, true)) {
                throw ValidationException::withMessages(['changes' => __('quizzes.regrade.not_possible', ['name' => $question->name ?? ''])]);
            }

            $chosen[$question->id] = $choice->correction;
            $changes[] = new QuestionChangeData(
                $question->id,
                $choice->correction,
                $choice->correction->usesNewVersion() ? $question->versionId : null,
                $question->name,
                $question->number,
            );
        }

        $counts = fn (QuizSlot $slot): bool => $slot->max_mark > 0 && (isset($chosen[(int) $slot->question_id]) ? $chosen[(int) $slot->question_id] !== Correction::NotCounted : $slot->is_counted);

        if (! array_any(QuizSlot::query()->where('quiz_id', $quizId)->get()->all(), $counts)) {
            throw ValidationException::withMessages(['changes' => __('quizzes.regrade.nothing_left')]);
        }

        return $changes;
    }
}
