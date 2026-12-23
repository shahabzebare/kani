<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\ActivityMarkData;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Services\Results;
use Modules\Quizzes\Services\ReviewPolicy;

/**
 * Sends the marks of a quiz that the gradebook doesn't have yet, for all students at once.
 *
 * Which attempts those are is written in PostgreSQL, so a lost job loses nothing: RecoverAttempts starts another.
 */
final readonly class SendMarks
{
    private const int ATTEMPTS_AT_ONCE = 1000;

    public function __construct(
        private ActivityColumns $columns,
        private ActivityMarks $marks,
        private Results $results,
        private ReviewPolicy $policy,
    ) {}

    public function handle(int $quizId): void
    {
        do {
            $sent = DB::transaction(fn (): int => $this->send($quizId));
        } while ($sent === self::ATTEMPTS_AT_ONCE);
    }

    private function send(int $quizId): int
    {
        // One at a time for each quiz.
        $quiz = Quiz::query()->lock('for no key update')->find($quizId);

        if ($quiz === null) {
            return 0;
        }

        $changed = Attempt::query()->toSend()->where('quiz_id', $quizId)->orderBy('id')->limit(self::ATTEMPTS_AT_ONCE)->lockForUpdate()->get(['id', 'user_id']);

        if ($changed->isEmpty()) {
            return 0;
        }

        $maxPoints = $this->columns->findMany([$quizId])[$quizId]->maxPoints ?? null;
        $byUser = [];

        foreach (Attempt::query()->ofQuiz($quizId)->finished()->whereIn('user_id', $changed->pluck('user_id'))->orderBy('number')->get(['id', 'user_id', 'total_mark']) as $attempt) {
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

        $this->count($quizId, array_keys($byUser), array_values(array_filter($counted)));
        Attempt::query()->whereKey($changed->modelKeys())->toBase()->update(['marks_sent' => true]);
        $this->marks->record($quizId, $marks, 'quiz', null);

        return $changed->count();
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
