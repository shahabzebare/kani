<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Models\Regrade;

/**
 * The new marks of all answers to the corrected questions.
 *
 * Equal answers get equal marks, so PHP marks each different answer once and PostgreSQL does the rest in one statement,
 * for a class of any size. The preview and the real change run the same SQL.
 */
final readonly class CorrectedAnswers
{
    private const string SQL = <<<'SQL'
        WITH marks AS (
            SELECT * FROM jsonb_to_recordset(?::jsonb) AS mark (version_id bigint, answer text, fraction numeric)
        ), answers AS (
            SELECT answer.attempt_id, answer.position, answer.question_version_id, answer.auto_mark, answer.manual_mark, answer.needs_grading,
                answer.slot_id <> ALL (?::bigint[]) AS is_counted,
                answer.question_version_id = ANY (?::bigint[]) AS is_corrected,
                CASE
                    WHEN answer.question_version_id <> ALL (?::bigint[]) THEN answer.auto_mark
                    WHEN answer.slot_id = ANY (?::bigint[]) THEN coalesce(round(mark.fraction * answer.max_mark, 5), 0)
                    WHEN answer.question_version_id = ANY (?::bigint[]) THEN answer.max_mark
                    ELSE round(mark.fraction * answer.max_mark, 5)
                END AS new_mark
            FROM quiz_attempts AS attempt
            JOIN quiz_attempt_questions AS answer ON answer.attempt_id = attempt.id
            LEFT JOIN marks AS mark ON mark.version_id = answer.question_version_id AND mark.answer = coalesce(md5(answer.response::text), '')
            WHERE attempt.quiz_id = ? AND NOT attempt.is_preview AND attempt.state IN ('needs_grading', 'graded')
        )
        SQL;

    /**
     * @param  string  $marks  JSON: version_id, answer (its MD5, empty without an answer) and fraction
     * @param  list<int>  $versionIds  all versions of the corrected questions
     * @param  list<int>  $fullMarkIds  those among them that give everybody the full mark
     * @param  list<int>  $uncountedSlotIds
     */
    public function __construct(
        private int $quizId,
        private string $marks,
        private array $versionIds,
        private array $fullMarkIds,
        private array $uncountedSlotIds,
    ) {}

    /**
     * What every marked attempt would come to.
     *
     * @return list<object{id: int, user_id: int, old_total: float|null, new_total: float|null, by_hand: int}> by number
     */
    public function totals(): array
    {
        /** @var list<object{id: int, user_id: int, old_total: float|null, new_total: float|null, by_hand: int}> $rows */
        $rows = DB::select(self::SQL.<<<'SQL'
            , sums AS (
                SELECT attempt_id,
                    bool_or(is_counted AND coalesce(manual_mark, new_mark) IS NULL) AS is_waiting,
                    coalesce(sum(coalesce(manual_mark, new_mark)) FILTER (WHERE is_counted), 0) AS total,
                    count(*) FILTER (WHERE is_corrected AND is_counted AND manual_mark IS NOT NULL) AS by_hand
                FROM answers GROUP BY attempt_id
            )
            SELECT attempt.id, attempt.user_id, attempt.total_mark::float AS old_total,
                CASE WHEN sums.is_waiting THEN NULL ELSE sums.total::float END AS new_total, sums.by_hand
            FROM sums JOIN quiz_attempts AS attempt ON attempt.id = sums.attempt_id
            ORDER BY attempt.number
        SQL, $this->bindings());

        return $rows;
    }

    /**
     * Writes the marks and their history. A mark given by hand still counts instead.
     */
    public function write(Regrade $regrade): void
    {
        DB::insert(self::SQL.<<<'SQL'
            , changed AS (
                UPDATE quiz_attempt_questions AS question
                SET auto_mark = answers.new_mark,
                    needs_grading = answers.is_counted AND coalesce(answers.manual_mark, answers.new_mark) IS NULL,
                    -- A page where someone is marking this answer by hand is out of date now.
                    grading_revision = question.grading_revision + 1,
                    updated_at = now()
                FROM answers
                WHERE answers.is_corrected AND question.attempt_id = answers.attempt_id AND question.position = answers.position
                    AND (answers.auto_mark IS DISTINCT FROM answers.new_mark
                        OR answers.needs_grading <> (answers.is_counted AND coalesce(answers.manual_mark, answers.new_mark) IS NULL))
                RETURNING answers.*
            )
            INSERT INTO quiz_mark_changes (attempt_id, position, question_version_id, actor_id, kind, old_mark, new_mark, old_auto_mark, new_auto_mark, regrade_id)
            SELECT attempt_id, position, question_version_id, ?::bigint, 'regrade', coalesce(manual_mark, auto_mark), coalesce(manual_mark, new_mark), auto_mark, new_mark, ?::bigint
            FROM changed ORDER BY attempt_id, position
        SQL, [...$this->bindings(), $regrade->confirmed_by, $regrade->id]);
    }

    /**
     * @return list<int|string>
     */
    private function bindings(): array
    {
        $list = fn (array $ids): string => '{'.implode(',', $ids).'}';

        return [
            $this->marks,
            $list($this->uncountedSlotIds),
            $list($this->versionIds),
            $list($this->versionIds),
            $list($this->uncountedSlotIds),
            $list($this->fullMarkIds),
            $this->quizId,
        ];
    }
}
