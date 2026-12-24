<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

use Illuminate\Support\Facades\DB;

/**
 * Writes answers of any number of attempts to PostgreSQL in one statement.
 */
final readonly class AnswerWriter
{
    /**
     * @param  list<Snapshot>  $snapshots
     */
    public function write(array $snapshots): void
    {
        $rows = [];

        foreach ($snapshots as $snapshot) {
            foreach ($snapshot->changes as $change) {
                $response = $change->response();
                // The answer is JSON already, so it goes in as it is.
                $rows[] = '{"attempt_id":'.$snapshot->attemptId.',"position":'.$change->position
                    .($response === null ? '' : ',"is_touched":true,"response":'.$response)
                    .($change->flag === '' ? '' : ',"flagged":'.($change->flag === '1' ? 'true' : 'false')).'}';
            }
        }

        if ($rows === []) {
            return;
        }

        DB::update(<<<'SQL'
            UPDATE quiz_attempt_questions AS question
            SET response = CASE WHEN change.is_touched THEN change.response ELSE question.response END,
                answered = CASE WHEN change.is_touched THEN change.response IS NOT NULL ELSE question.answered END,
                flagged = coalesce(change.flagged, question.flagged),
                updated_at = now()
            FROM jsonb_to_recordset(?::jsonb) AS change (attempt_id bigint, position smallint, is_touched boolean, response jsonb, flagged boolean)
            WHERE question.attempt_id = change.attempt_id AND question.position = change.position
        SQL, ['['.implode(',', $rows).']']);
    }
}
