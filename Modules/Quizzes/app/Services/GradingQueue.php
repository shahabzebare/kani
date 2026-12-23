<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Quizzes\Data\GradingSlotData;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Models\QuizSlot;
use Modules\Quizzes\Queries\AttemptQuery;
use Modules\Quizzes\Queries\AttemptQuestionQuery;

/**
 * The answers that wait for a person.
 */
final readonly class GradingQueue
{
    public function __construct(private QuestionBank $bank) {}

    /**
     * Questions that have, or had, answers for a person to mark.
     *
     * @return list<GradingSlotData>
     */
    public function slots(Quiz $quiz): array
    {
        /** @var array<int, object{waiting: int, total: int}> $counts */
        $counts = $this->byHand()
            ->whereIn('slot_id', QuizSlot::query()->where('quiz_id', $quiz->id)->select('id'))
            ->toBase()->groupBy('slot_id')
            ->get(['slot_id', DB::raw('count(*) FILTER (WHERE needs_grading) AS waiting'), DB::raw('count(*) AS total')])
            ->keyBy('slot_id')->all();
        $slots = QuizSlot::query()->whereKey(array_keys($counts))->orderBy('position')->get();
        $questions = $this->bank->questions($quiz->course_id, array_values(array_filter($slots->pluck('question_id')->all(), is_int(...))));

        return array_values($slots->map(fn (QuizSlot $slot): GradingSlotData => new GradingSlotData(
            slotId: $slot->id,
            number: $slot->position,
            name: $slot->question_id === null ? __('quizzes.random_question') : $questions[$slot->question_id]->name,
            waiting: $counts[$slot->id]->waiting,
            total: $counts[$slot->id]->total,
        ))->all());
    }

    /**
     * In an order that says nothing about who wrote them or when, and is the same for everyone who marks.
     *
     * @return array{rows: list<AttemptQuestion>, total: int}
     */
    public function answers(int $quizId, int $slotId, bool $isAll, int $page, int $perPage): array
    {
        $query = $this->byHand()
            ->where('slot_id', $slotId)
            ->whereHas('attempt', fn (AttemptQuery $attempt): AttemptQuery => $attempt->ofQuiz($quizId))
            ->when(! $isAll, fn (AttemptQuestionQuery $query): AttemptQuestionQuery => $query->where('needs_grading', true));

        return [
            'total' => $query->count(),
            'rows' => array_values($query->with('attempt')->orderByRaw($this->hash())->forPage($page, $perPage)->get()->all()),
        ];
    }

    public function code(AttemptQuestion $row): string
    {
        return mb_strtoupper(mb_substr(md5("{$row->attempt_id}-{$row->slot_id}"), 0, 4));
    }

    private function hash(): string
    {
        return "md5(attempt_id || '-' || slot_id)";
    }

    /**
     * Answers that no computer could mark, of students and not of previews.
     */
    private function byHand(): AttemptQuestionQuery
    {
        return AttemptQuestion::query()
            ->where(fn (AttemptQuestionQuery $query): AttemptQuestionQuery => $query
                ->where('needs_grading', true)
                ->orWhere(fn (AttemptQuestionQuery $marked): AttemptQuestionQuery => $marked->whereNull('auto_mark')->whereNotNull('manual_mark')))
            ->whereHas('attempt', fn (AttemptQuery $attempt): AttemptQuery => $attempt->where('is_preview', false)->whereIn('state', [AttemptState::NeedsGrading, AttemptState::Graded]));
    }
}
