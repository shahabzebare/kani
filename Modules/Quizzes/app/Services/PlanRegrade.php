<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\GradebookMarkData;
use Modules\Grades\Data\GradeColumnData;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Data\AnswerData;
use Modules\Quizzes\Data\QuestionChangeData;
use Modules\Quizzes\Data\RegradeSummaryData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\Correction;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;

/**
 * Works out what a regrade would do. It reads only, and is used for the preview and again when it is applied.
 */
final readonly class PlanRegrade
{
    /** Points are kept with three decimals. */
    private const float SMALLEST = 0.0005;

    public function __construct(
        private QuestionBank $bank,
        private LoadMarkingRules $rules,
        private MarkAnswers $marking,
        private Results $results,
        private ReviewPolicy $policy,
        private ActivityColumns $columns,
        private ActivityMarks $marks,
    ) {}

    /**
     * @param  list<QuestionChangeData>  $changes
     */
    public function of(Quiz $quiz, array $changes): RegradePlan
    {
        $slots = QuizSlot::query()->where('quiz_id', $quiz->id)->get();
        $versions = $this->versions($quiz->id, $changes);
        $rules = $this->change($this->rules->of($quiz->id), $changes, $versions, array_values($slots->all()));
        $versionIds = array_merge(...array_values($versions));
        $fullMarkIds = array_values(array_filter($versionIds, fn (int $id): bool => ($rules->byVersion[$id] ?? null)?->correction === Correction::FullMarks));
        $sum = array_sum(array_map(fn (QuizSlot $slot): float => in_array($slot->id, $rules->uncountedSlotIds, true) ? 0.0 : $slot->max_mark, $slots->all()));

        $answers = new CorrectedAnswers(
            $quiz->id,
            $this->markOnce($quiz->id, $rules, array_values(array_diff($versionIds, $fullMarkIds))),
            $versionIds,
            $fullMarkIds,
            $rules->uncountedSlotIds,
        );
        $totals = $answers->totals();
        $column = $this->columns->findMany([$quiz->id])[$quiz->id] ?? null;
        $students = $this->students($quiz, $totals, $sum, $column);

        return new RegradePlan($rules, $answers, $sum, $students, $this->summary($quiz->id, $students, $totals, $column));
    }

    /**
     * What the numbers of a preview depend on besides the attempts. When it changes, a teacher has to look again.
     */
    public function basis(Quiz $quiz): string
    {
        $column = $this->columns->findMany([$quiz->id])[$quiz->id] ?? null;

        return hash('sha256', serialize([$quiz->sum_marks, $quiz->grade_method, $column?->maxPoints, $column?->passPoints, $this->rules->of($quiz->id)]));
    }

    /**
     * All versions of the changed questions, not only those that students have now: someone could be starting.
     *
     * @param  list<QuestionChangeData>  $changes
     * @return array<int, list<int>> by question
     */
    private function versions(int $quizId, array $changes): array
    {
        $given = DB::table('quiz_attempts AS attempt')
            ->join('quiz_attempt_questions AS answer', 'answer.attempt_id', '=', 'attempt.id')
            ->where('attempt.quiz_id', $quizId)
            ->distinct()->pluck('answer.question_version_id')->all();
        /** @var list<int> $given */
        $histories = $this->bank->histories($given);
        $versions = [];

        foreach ($changes as $change) {
            $versions[$change->questionId] = array_keys($histories[$change->questionId]->versions);
        }

        return $versions;
    }

    /**
     * @param  list<QuestionChangeData>  $changes
     * @param  array<int, list<int>>  $versions
     * @param  list<QuizSlot>  $slots
     */
    private function change(MarkingRules $rules, array $changes, array $versions, array $slots): MarkingRules
    {
        $byVersion = $rules->byVersion;
        $uncounted = array_fill_keys($rules->uncountedSlotIds, true);

        foreach ($changes as $change) {
            foreach ($versions[$change->questionId] as $id) {
                unset($byVersion[$id]);

                if ($change->correction === Correction::FullMarks) {
                    $byVersion[$id] = new MarkingRule(Correction::FullMarks);
                } elseif ($change->correction->usesNewVersion() && $id !== $change->versionId) {
                    $byVersion[$id] = new MarkingRule($change->correction, $change->versionId);
                }
            }

            foreach ($slots as $slot) {
                if ($slot->question_id === $change->questionId) {
                    unset($uncounted[$slot->id]);

                    if ($change->correction === Correction::NotCounted) {
                        $uncounted[$slot->id] = true;
                    }
                }
            }
        }

        return new MarkingRules($byVersion, array_keys($uncounted));
    }

    /**
     * @param  list<int>  $versionIds
     */
    private function markOnce(int $quizId, MarkingRules $rules, array $versionIds): string
    {
        /** @var list<object{version_id: int, answer: string, response: string|null}> $rows */
        $rows = DB::table('quiz_attempts AS attempt')
            ->join('quiz_attempt_questions AS answer', 'answer.attempt_id', '=', 'attempt.id')
            ->where('attempt.quiz_id', $quizId)
            ->where('attempt.is_preview', false)
            ->whereIn('attempt.state', [AttemptState::NeedsGrading, AttemptState::Graded])
            ->whereIn('answer.question_version_id', $versionIds)
            ->groupBy('answer.question_version_id', 'answer.response')
            ->selectRaw("answer.question_version_id AS version_id, coalesce(md5(answer.response::text), '') AS answer, answer.response::text AS response")
            ->get()->all();

        $marked = $this->marking->mark($rules, array_map(function (object $row): AnswerData {
            /** @var array<string, mixed>|null $response */
            $response = $row->response === null ? null : json_decode($row->response, true, flags: JSON_THROW_ON_ERROR);

            return new AnswerData($row->version_id, $response);
        }, $rows));

        return json_encode(array_map(fn (object $row, int $index): array => [
            'version_id' => $row->version_id,
            'answer' => $row->answer,
            'fraction' => $marked[$index]->fraction,
        ], $rows, array_keys($rows)), JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<object{id: int, user_id: int, old_total: float|null, new_total: float|null, by_hand: int}>  $totals
     * @return list<StudentChange>
     */
    private function students(Quiz $quiz, array $totals, float $sum, ?GradeColumnData $column): array
    {
        $before = [];
        $after = [];

        foreach ($totals as $row) {
            $before[$row->user_id][] = new Attempt()->forceFill(['id' => $row->id, 'total_mark' => $row->old_total]);
            $after[$row->user_id][] = new Attempt()->forceFill(['id' => $row->id, 'total_mark' => $row->new_total]);
        }

        $changed = [];

        foreach ($before as $userId => $attempts) {
            $old = $this->points($quiz, $attempts, $quiz->sum_marks, $column);
            $new = $this->points($quiz, $after[$userId], $sum, $column);

            if (($old === null) !== ($new === null) || abs((float) $old - (float) $new) >= self::SMALLEST) {
                $changed[$userId] = [$old, $new];
            }
        }

        $entries = $this->marks->findMany($quiz->id, array_keys($changed));
        $isShown = $column?->isShown === true && $this->policy->showsMarks($quiz);
        $students = [];

        foreach ($changed as $userId => [$old, $new]) {
            $entry = $entries[$userId] ?? null;
            $students[] = new StudentChange(
                $userId,
                $old,
                $new,
                wasSeen: $isShown && $old !== null && $entry?->isWithheld !== true,
                isKept: $column?->isLocked === true || ($entry instanceof GradebookMarkData && $this->isKept($entry, $old)),
            );
        }

        return $students;
    }

    /**
     * @param  non-empty-list<Attempt>  $attempts
     */
    private function points(Quiz $quiz, array $attempts, float $sum, ?GradeColumnData $column): ?float
    {
        $total = $this->results->of($quiz->grade_method, $attempts)->total;

        return $total === null ? null : $this->results->scale($total, $sum, $column->maxPoints ?? (string) $sum);
    }

    /**
     * Whether the gradebook has another mark for this student than the quiz.
     */
    private function isKept(GradebookMarkData $entry, ?float $old): bool
    {
        return $entry->overridePoints !== null || ($entry->points !== null && $old !== null && abs((float) $entry->points - $old) >= self::SMALLEST);
    }

    /**
     * @param  list<StudentChange>  $students
     * @param  list<object{id: int, user_id: int, old_total: float|null, new_total: float|null, by_hand: int}>  $totals
     */
    private function summary(int $quizId, array $students, array $totals, ?GradeColumnData $column): RegradeSummaryData
    {
        $count = fn (callable $is): int => count(array_filter($students, $is));
        $isDown = fn (StudentChange $student): bool => $student->old !== null && $student->new !== null && $student->new < $student->old;
        $isUp = fn (StudentChange $student): bool => $student->old !== null && $student->new !== null && $student->new > $student->old;
        $pass = $column?->passPoints === null ? null : (float) $column->passPoints;
        $passes = fn (?float $points): bool => $points !== null && $points >= $pass;

        return new RegradeSummaryData(
            students: count(array_unique(array_column($totals, 'user_id'))),
            up: $count($isUp),
            down: $count($isDown),
            other: $count(fn (StudentChange $student): bool => $student->old === null || $student->new === null),
            nowPass: $pass === null ? 0 : $count(fn (StudentChange $student): bool => $student->old !== null && ! $passes($student->old) && $passes($student->new)),
            nowFail: $pass === null ? 0 : $count(fn (StudentChange $student): bool => $passes($student->old) && $student->new !== null && ! $passes($student->new)),
            seen: $count(fn (StudentChange $student): bool => $student->wasSeen),
            seenDown: $count(fn (StudentChange $student): bool => $student->wasSeen && $isDown($student)),
            kept: $count(fn (StudentChange $student): bool => $student->isKept),
            byHand: array_sum(array_column($totals, 'by_hand')),
            running: Attempt::query()->ofQuiz($quizId)->whereIn('state', [AttemptState::InProgress, AttemptState::Submitted])->count(),
        );
    }
}
