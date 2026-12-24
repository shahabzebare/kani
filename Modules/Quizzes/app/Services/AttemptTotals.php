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
                SELECT bool_or(needs_grading) AS is_waiting, sum(coalesce(manual_mark, auto_mark, 0)) AS total
                FROM quiz_attempt_questions WHERE attempt_id = ?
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
}
