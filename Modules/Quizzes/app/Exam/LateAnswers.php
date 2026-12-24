<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Modules\Quizzes\Models\Attempt;
use Modules\Quizzes\Models\AttemptQuestion;
use Modules\Quizzes\Models\LateAnswer;

/**
 * Keeps answers that arrive after an attempt was handed in, such as from a phone that was offline at the end.
 */
final readonly class LateAnswers
{
    /**
     * Only answers that differ from the ones handed in are kept. A newer late answer replaces the one before.
     *
     * @param  array<int, array<string, mixed>|null>  $answers  keyed by position
     * @return int how many differ
     */
    public function keep(Attempt $attempt, int $seq, array $answers): int
    {
        if ($attempt->is_preview) {
            return 0;
        }

        $rows = [];

        foreach (AttemptQuestion::query()->ofAttempt($attempt->id)->inOrder() as $question) {
            $answer = $answers[$question->position] ?? null;

            // Not "!==": PostgreSQL gives the keys of a document back in its own order.
            if ($answer !== null && $answer !== $question->response) {
                $rows[] = ['attempt_id' => $attempt->id, 'position' => $question->position, 'seq' => $seq, 'received_at' => now(), 'response' => json_encode($answer, JSON_THROW_ON_ERROR)];
            }
        }

        LateAnswer::query()->pending()->where('attempt_id', $attempt->id)->whereIn('position', array_column($rows, 'position'))->delete();
        LateAnswer::query()->insertOrIgnore($rows);

        return count($rows);
    }
}
