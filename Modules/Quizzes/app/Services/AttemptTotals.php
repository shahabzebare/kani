<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Events\AttemptGraded;
use Modules\Quizzes\Jobs\RunSendMarks;
use Modules\Quizzes\Models\Attempt;

/**
 * Adds up an attempt after its marks changed, and lets the gradebook know.
 */
final readonly class AttemptTotals
{
    /**
     * Call it in the transaction that changed the marks, with the attempt locked.
     */
    public function refresh(Attempt $attempt): void
    {
        $row = DB::selectOne(<<<'SQL'
            UPDATE quiz_attempts AS attempt
            SET state = CASE WHEN sums.is_waiting THEN 'needs_grading' ELSE 'graded' END,
                total_mark = CASE WHEN sums.is_waiting THEN NULL ELSE sums.total END,
                graded_at = CASE WHEN sums.is_waiting THEN NULL ELSE now() END,
                marks_sent = false, updated_at = now()
            FROM (
                SELECT bool_or(question.needs_grading) AS is_waiting,
                    coalesce(sum(coalesce(question.manual_mark, question.auto_mark, 0)) FILTER (WHERE slot.is_counted), 0) AS total
                FROM quiz_attempt_questions AS question JOIN quiz_slots AS slot ON slot.id = question.slot_id
                WHERE question.attempt_id = ?
            ) AS sums
            WHERE attempt.id = ?
            RETURNING sums.is_waiting
        SQL, [$attempt->id, $attempt->id]);

        if ($attempt->is_preview) {
            return;
        }

        dispatch(new RunSendMarks($attempt->quiz_id))->afterCommit();

        if (is_object($row) && property_exists($row, 'is_waiting') && $row->is_waiting === false) {
            event(new AttemptGraded($attempt->id, $attempt->quiz_id, $attempt->user_id));
        }
    }

    /**
     * The same for every marked attempt of a quiz, after a regrade. Attempts whose total stays are not touched.
     *
     * @return list<int> the students whose attempts changed
     */
    public function refreshQuiz(int $quizId): array
    {
        /** @var list<object{user_id: int}> $rows */
        $rows = DB::select(<<<'SQL'
            WITH sums AS (
                SELECT question.attempt_id, bool_or(question.needs_grading) AS is_waiting,
                    coalesce(sum(coalesce(question.manual_mark, question.auto_mark, 0)) FILTER (WHERE slot.is_counted), 0) AS total
                FROM quiz_attempts AS attempt
                JOIN quiz_attempt_questions AS question ON question.attempt_id = attempt.id
                JOIN quiz_slots AS slot ON slot.id = question.slot_id
                WHERE attempt.quiz_id = ? AND NOT attempt.is_preview AND attempt.state IN ('needs_grading', 'graded')
                GROUP BY question.attempt_id
            ), changed AS (
                UPDATE quiz_attempts AS attempt
                SET state = CASE WHEN sums.is_waiting THEN 'needs_grading' ELSE 'graded' END,
                    total_mark = CASE WHEN sums.is_waiting THEN NULL ELSE sums.total END,
                    graded_at = CASE WHEN sums.is_waiting THEN NULL ELSE coalesce(attempt.graded_at, now()) END,
                    updated_at = now()
                FROM sums
                WHERE attempt.id = sums.attempt_id
                    AND attempt.total_mark IS DISTINCT FROM (CASE WHEN sums.is_waiting THEN NULL ELSE sums.total END)
                RETURNING attempt.user_id
            )
            SELECT DISTINCT user_id FROM changed ORDER BY user_id
        SQL, [$quizId]);

        return array_column($rows, 'user_id');
    }
}
