<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\Quiz;
use Modules\Quizzes\Services\QuizMarks;

/**
 * Sends the marks of a quiz that the gradebook doesn't have yet, for all students at once.
 *
 * Which attempts those are is written in PostgreSQL, so a lost job loses nothing: RecoverAttempts starts another.
 */
final readonly class SendMarks
{
    private const int ATTEMPTS_AT_ONCE = 1000;

    public function __construct(private QuizMarks $marks) {}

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

        Attempt::query()->whereKey($changed->modelKeys())->toBase()->update(['marks_sent' => true]);
        $this->marks->send($quiz, array_values(array_unique(array_map(fn (Attempt $attempt): int => $attempt->user_id, $changed->all()))), 'quiz', null);

        return $changed->count();
    }
}
