<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\ActivityMarkData;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;

/**
 * Works out what the attempts of students come to, and gives it to the gradebook.
 */
final readonly class QuizMarks
{
    public function __construct(
        private ActivityColumns $columns,
        private ActivityMarks $marks,
        private Results $results,
        private ReviewPolicy $policy,
    ) {}

    /**
     * Call it in a transaction that has locked the quiz.
     *
     * @param  list<int>  $userIds
     * @param  string  $source  for the grade history
     */
    public function send(Quiz $quiz, array $userIds, string $source, ?int $actorId): void
    {
        $maxPoints = $this->columns->findMany([$quiz->id])[$quiz->id]->maxPoints ?? null;
        $byUser = [];

        foreach (Attempt::query()->ofQuiz($quiz->id)->finished()->whereIn('user_id', $userIds)->orderBy('number')->get(['id', 'user_id', 'total_mark']) as $attempt) {
            $byUser[$attempt->user_id][] = $attempt;
        }

        $releasedAt = $this->policy->showsMarks($quiz) ? now()->toImmutable() : null;
        $marks = [];
        $counted = [];

        foreach ($byUser as $userId => $attempts) {
            $result = $this->results->of($quiz->grade_method, $attempts);
            $counted[] = $result->countedAttemptId;
            $marks[] = new ActivityMarkData(
                userId: $userId,
                points: $result->total === null || $maxPoints === null ? null : (string) $this->results->points($quiz, $result->total, $maxPoints),
                status: $result->status,
                releasedAt: $releasedAt,
            );
        }

        $this->count($quiz->id, array_keys($byUser), array_values(array_filter($counted)));
        $this->marks->record($quiz->id, $marks, $source, $actorId);
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $attemptIds
     */
    private function count(int $quizId, array $userIds, array $attemptIds): void
    {
        $attempts = Attempt::query()->ofQuiz($quizId)->toBase();

        $attempts->clone()->whereIn('user_id', $userIds)->where('is_counted', true)->whereNotIn('id', $attemptIds)->update(['is_counted' => false]);
        $attempts->clone()->whereIn('id', $attemptIds)->where('is_counted', false)->update(['is_counted' => true]);
    }
}
