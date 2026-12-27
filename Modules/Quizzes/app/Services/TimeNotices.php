<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Quizzes\Events\StudentTimesChanged;
use Modules\Quizzes\Models\Quiz;

/**
 * Announces new times to the students whose own times changed, and to nobody else.
 */
final readonly class TimeNotices
{
    /**
     * @param  array<int, Quiz>  $before  keyed by student id, from StudentTimes
     * @param  array<int, Quiz>  $after  the same students
     * @return list<int> the students whose times changed
     */
    public function send(array $before, array $after, int $actorId): array
    {
        $changed = [];

        foreach ($after as $studentId => $quiz) {
            if ($this->times($quiz) !== $this->times($before[$studentId])) {
                $changed[$this->times($quiz)][] = $studentId;
            }
        }

        foreach ($changed as $studentIds) {
            $quiz = $after[$studentIds[0]];
            event(new StudentTimesChanged($quiz->course_id, $quiz->id, $actorId, $quiz->opens_at, $quiz->closes_at, $studentIds));
        }

        return array_merge(...array_values($changed));
    }

    private function times(Quiz $quiz): string
    {
        return "{$quiz->opens_at?->getTimestamp()}|{$quiz->closes_at?->getTimestamp()}|{$quiz->time_limit_seconds}";
    }
}
