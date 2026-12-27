<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Data\OptionData;
use Modules\Questions\Data\StudentQuestionData;
use Modules\Questions\Enums\QuestionKind;
use Modules\Quizzes\Data\RegradeQuestionData;
use Modules\Quizzes\Enums\Correction;
use Modules\Quizzes\Enums\VersionProblem;
use Modules\Quizzes\Models\QuizSlot;

/**
 * The questions that students have met in a quiz, and what can still be done about each.
 */
final readonly class UsedQuestions
{
    public function __construct(
        private QuestionBank $bank,
        private QuestionEngine $engine,
        private LoadMarkingRules $rules,
    ) {}

    /**
     * @return list<UsedQuestion> in the order of the quiz, those drawn at random last
     */
    public function of(int $quizId): array
    {
        /** @var array<int, int> $answers marked answers by version */
        $answers = DB::table('quiz_attempts AS attempt')
            ->join('quiz_attempt_questions AS answer', 'answer.attempt_id', '=', 'attempt.id')
            ->where('attempt.quiz_id', $quizId)
            ->where('attempt.is_preview', false)
            ->groupBy('answer.question_version_id')
            ->selectRaw("answer.question_version_id AS id, count(*) FILTER (WHERE attempt.state IN ('needs_grading', 'graded')) AS marked")
            ->pluck('marked', 'id')->all();
        $slots = QuizSlot::query()->where('quiz_id', $quizId)->whereNotNull('question_id')->orderBy('position')->get();
        $used = [];

        foreach ($this->bank->histories(array_keys($answers)) as $history) {
            $own = $slots->where('question_id', $history->id);
            $versionIds = array_values(array_intersect(array_keys($history->versions), array_keys($answers)));

            $used[] = new UsedQuestion(
                $history,
                $versionIds,
                array_values($own->map(fn (QuizSlot $slot): int => $slot->id)->all()),
                $own->first()?->position,
                array_sum(array_map(fn (int $id): int => $answers[$id], $versionIds)),
            );
        }

        usort($used, fn (UsedQuestion $a, UsedQuestion $b): int => [$a->number ?? PHP_INT_MAX, $a->history->id] <=> [$b->number ?? PHP_INT_MAX, $b->history->id]);

        return $used;
    }

    /**
     * @param  list<UsedQuestion>  $used  all of the quiz
     * @return list<RegradeQuestionData>
     */
    public function describe(int $quizId, array $used): array
    {
        $rules = $this->rules->of($quizId);
        $students = $this->engine->forStudents(array_values(array_unique(array_merge(...array_map(
            fn (UsedQuestion $question): array => array_values(array_filter([...$question->versionIds, $question->history->currentVersionId])),
            $used,
        )))));
        $countedSlots = QuizSlot::query()->where('quiz_id', $quizId)->where('is_counted', true)->where('max_mark', '>', 0)->ids();

        return array_map(function (UsedQuestion $question) use ($rules, $students, $countedSlots): RegradeQuestionData {
            $current = $question->history->currentVersionId;
            $isUncounted = array_intersect($question->slotIds, $rules->uncountedSlotIds) !== [];
            $corrections = array_map(fn (int $id): ?Correction => ($rules->byVersion[$id] ?? null)?->correction, $question->versionIds);
            // Versions whose answers are not marked with the newest key yet.
            $behind = array_filter($question->versionIds, fn (int $id): bool => $rules->gradedVersion($id) !== $current);
            $isFull = array_all($corrections, fn (?Correction $correction): bool => $correction === Correction::FullMarks);
            $isStrict = ! $isUncounted && $behind === [] && array_all($corrections, fn (?Correction $correction): bool => ! $correction instanceof Correction || $correction === Correction::Version);
            $isEither = ! $isUncounted && $behind === [] && in_array(Correction::Either, $corrections, true);
            $problem = $this->problem($question, $students, $isStrict);

            $options = array_keys(array_filter([
                Correction::Version->value => ! $problem instanceof VersionProblem,
                Correction::Either->value => ! $isEither && array_diff($question->versionIds, [$current]) !== [] && in_array($problem, [null, VersionProblem::Same], true),
                Correction::FullMarks->value => $isUncounted || ! $isFull,
                Correction::NotCounted->value => $question->slotIds !== [] && ! $isUncounted && array_diff($countedSlots, $question->slotIds) !== [],
                Correction::Original->value => $isUncounted || array_filter($corrections) !== [],
            ]));

            return new RegradeQuestionData(
                id: $question->history->id,
                number: $question->number,
                name: $question->history->name,
                kind: $question->history->kind,
                editUrl: $question->history->editUrl,
                answers: $question->answers,
                correction: $isUncounted ? Correction::NotCounted : (array_values(array_filter($corrections))[0] ?? null),
                options: array_map(Correction::from(...), $options),
                versionId: $current,
                version: $question->history->versions[$current ?? 0] ?? null,
                problem: $problem,
                isOutdated: ! $isUncounted && ! $isFull && $current !== null && $behind !== [] && $question->history->kind !== QuestionKind::Essay,
            );
        }, $used);
    }

    /**
     * Whether a question changed in the bank after students answered it. Cheap enough for every visit of the quiz:
     * attempts are only looked at when a question has an old version.
     */
    public function hasOutdated(int $quizId): bool
    {
        $slots = QuizSlot::query()->where('quiz_id', $quizId)->where('is_counted', true)->whereNotNull('question_id')->get();
        $current = $this->bank->currentVersions(array_values($slots->map(fn (QuizSlot $slot): int => (int) $slot->question_id)->all()));
        $old = [];

        foreach ($this->bank->histories(array_values($current)) as $question) {
            if ($question->kind !== QuestionKind::Essay) {
                $old = [...$old, ...array_diff(array_keys($question->versions), [$question->currentVersionId])];
            }
        }

        if ($old === []) {
            return false;
        }

        $rules = $this->rules->of($quizId);
        $open = array_filter($old, fn (int $id): bool => ($rules->byVersion[$id] ?? null)?->correction !== Correction::FullMarks
            && ! in_array($rules->gradedVersion($id), $current, true));

        return DB::table('quiz_attempt_questions AS answer')
            ->join('quiz_attempts AS attempt', 'attempt.id', '=', 'answer.attempt_id')
            ->whereIn('answer.question_version_id', $open)
            ->whereIn('answer.slot_id', $slots->modelKeys())
            ->where('attempt.is_preview', false)
            ->exists();
    }

    /**
     * @param  array<int, StudentQuestionData>  $students
     */
    private function problem(UsedQuestion $question, array $students, bool $isStrict): ?VersionProblem
    {
        $current = $question->history->currentVersionId;

        return match (true) {
            $question->history->kind === QuestionKind::Essay => VersionProblem::Essay,
            $current === null => VersionProblem::Draft,
            $this->hasOtherChoices($question->versionIds, $current, $students) => VersionProblem::Choices,
            $isStrict => VersionProblem::Same,
            default => null,
        };
    }

    /**
     * @param  list<int>  $versionIds
     * @param  array<int, StudentQuestionData>  $students
     */
    private function hasOtherChoices(array $versionIds, int $current, array $students): bool
    {
        $choices = function (int $id) use ($students): array {
            $ids = array_map(fn (OptionData $option): string => $option->id, $students[$id]->options);
            sort($ids);

            return $ids;
        };

        return array_any($versionIds, fn (int $id): bool => $choices($id) !== $choices($current));
    }
}
