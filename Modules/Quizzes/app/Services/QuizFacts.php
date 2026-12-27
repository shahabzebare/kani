<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Grades\Contracts\ActivityColumns;
use Modules\Quizzes\Data\QuizFactsData;
use Modules\Quizzes\Models\Quiz;

final readonly class QuizFacts
{
    public function __construct(private ActivityColumns $columns) {}

    /**
     * @param  Quiz  $quiz  with its slots, and for a student with the times that StudentTimes gives
     */
    public function of(Quiz $quiz, bool $isExtended = false): QuizFactsData
    {
        $column = $this->columns->findMany([$quiz->id])[$quiz->id] ?? null;

        return new QuizFactsData(
            opensAt: $quiz->opens_at,
            closesAt: $quiz->closes_at,
            timeLimit: $quiz->time_limit_seconds === null ? null : intdiv($quiz->time_limit_seconds, 60),
            isExtended: $isExtended,
            attemptsAllowed: $quiz->attempts_allowed,
            gradeMethod: $quiz->grade_method,
            navigation: $quiz->navigation,
            review: $quiz->review_preset,
            questions: $quiz->slots->count(),
            maxPoints: $column === null ? null : (float) $column->maxPoints,
            passPoints: $column?->passPoints === null ? null : (float) $column->passPoints,
            hasPassword: $quiz->password !== null,
            hasNetworks: $quiz->allowed_networks !== [],
        );
    }
}
