<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\GradeColumnData;
use Modules\Quizzes\Data\AttemptRowData;
use Modules\Quizzes\Data\ReviewOptionsData;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * Attempts in a list, with the marks this person may see.
 */
final readonly class OwnAttempts
{
    public function __construct(
        private ActivityColumns $columns,
        private ActivityMarks $marks,
        private ReviewPolicy $policy,
        private Results $results,
    ) {}

    /**
     * What a student sees of their own.
     *
     * @return array{rows: list<AttemptRowData>, points: float|null, running: int|null} "points" is the mark that counts
     */
    public function of(Quiz $quiz, int $userId): array
    {
        $attempts = Attempt::query()->ofQuiz($quiz->id)->where('user_id', $userId)->orderBy('number')->get();
        $column = $this->columns->findMany([$quiz->id])[$quiz->id] ?? null;
        $entry = $this->marks->findMany($quiz->id, [$userId])[$userId] ?? null;
        $isShown = $column?->isShown === true && $entry?->isWithheld !== true;
        $rows = [];
        $finished = null;

        foreach ($attempts as $attempt) {
            // The same for every attempt that is finished.
            $options = $attempt->submitted_at === null ? new ReviewOptionsData : $finished ??= $this->policy->options($quiz, $attempt);
            $rows[] = $this->row($quiz, $attempt, $isShown && $options->marks ? $column->maxPoints : null, $options->attempt);
        }

        return [
            'rows' => $rows,
            'points' => $isShown && $this->policy->showsMarks($quiz) && $entry?->points !== null ? (float) $entry->points : null,
            'running' => $attempts->first(fn (Attempt $attempt): bool => $attempt->submitted_at === null)?->id,
        ];
    }

    /**
     * Whether the teacher holds this mark back in the gradebook.
     */
    public function isHidden(int $quizId, int $userId, ?GradeColumnData $column): bool
    {
        return $column?->isShown !== true || ($this->marks->findMany($quizId, [$userId])[$userId]->isWithheld ?? false);
    }

    /**
     * @param  string|null  $maxPoints  null hides the mark
     */
    public function row(Quiz $quiz, Attempt $attempt, ?string $maxPoints, bool $canReview): AttemptRowData
    {
        return new AttemptRowData(
            id: $attempt->id,
            number: $attempt->number,
            state: $attempt->state,
            startedAt: $attempt->started_at,
            submittedAt: $attempt->submitted_at,
            submittedBy: $attempt->submitted_by,
            receipt: $attempt->receipt_code,
            points: $maxPoints === null || $attempt->total_mark === null ? null : $this->results->points($quiz, $attempt->total_mark, $maxPoints),
            isCounted: $attempt->is_counted,
            canReview: $canReview,
        );
    }
}
