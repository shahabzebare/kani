<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Grades\Enums\ActivityMarkStatus;
use Modules\Quizzes\Enums\GradeMethod;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * Turns attempts into the mark of a quiz.
 */
final readonly class Results
{
    /**
     * @param  non-empty-list<Attempt>  $attempts  all finished attempts of one student, by number
     */
    public function of(GradeMethod $method, array $attempts): StudentResult
    {
        $marked = array_values(array_filter($attempts, fn (Attempt $attempt): bool => $attempt->total_mark !== null));

        if ($method === GradeMethod::First || $method === GradeMethod::Last) {
            $counted = $method === GradeMethod::First ? $attempts[0] : $attempts[count($attempts) - 1];

            return new StudentResult($counted->id, $counted->total_mark, $counted->total_mark === null ? ActivityMarkStatus::Pending : ActivityMarkStatus::Final);
        }

        if ($marked === []) {
            return new StudentResult(null, null, ActivityMarkStatus::Pending);
        }

        $status = count($marked) < count($attempts) ? ActivityMarkStatus::Provisional : ActivityMarkStatus::Final;
        $totals = array_map(fn (Attempt $attempt): float => (float) $attempt->total_mark, $marked);

        return $method === GradeMethod::Average
            ? new StudentResult(null, array_sum(array_map(fn (float $total): float => max(0.0, $total), $totals)) / count($totals), $status)
            : new StudentResult($marked[(int) array_search(max($totals), $totals, true)]->id, max($totals), $status);
    }

    /**
     * Marks of the quiz as points of the gradebook. Never below 0, although single questions can be.
     */
    public function points(Quiz $quiz, float $total, string $maxPoints): float
    {
        return $this->scale($total, $quiz->sum_marks, $maxPoints);
    }

    /**
     * @param  float  $sum  the marks of all questions that count
     */
    public function scale(float $total, float $sum, string $maxPoints): float
    {
        return $sum < 0.000005 ? 0.0 : round(max(0, $total) * (float) $maxPoints / $sum, 3);
    }
}
