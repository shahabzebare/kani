<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Quizzes\Data\QuizSummaryData;
use Modules\Quizzes\Models\Quiz;

final readonly class QuizSummary
{
    public function __construct(private Results $results) {}

    /**
     * @param  list<int>|null  $within  limits it to the people of a group
     */
    public function of(Quiz $quiz, ?string $maxPoints, ?array $within): QuizSummaryData
    {
        $people = $within === null ? null : '{'.implode(',', $within).'}';

        /** @var object{running: int, finished: int, to_grade: int, late: int, average: float|null, median: float|null, highest: float|null, lowest: float|null} $row */
        $row = DB::selectOne(<<<'SQL'
            SELECT count(*) FILTER (WHERE state = 'in_progress') AS running,
                count(*) FILTER (WHERE submitted_at IS NOT NULL) AS finished,
                count(*) FILTER (WHERE state = 'needs_grading') AS to_grade,
                (SELECT count(DISTINCT late.attempt_id) FROM quiz_late_responses AS late JOIN quiz_attempts AS owner ON owner.id = late.attempt_id
                    WHERE owner.quiz_id = ? AND late.decision = 'pending' AND (?::bigint[] IS NULL OR owner.user_id = ANY (?::bigint[]))) AS late,
                avg(greatest(total_mark, 0)) FILTER (WHERE total_mark IS NOT NULL)::float AS average,
                percentile_cont(0.5) WITHIN GROUP (ORDER BY total_mark)::float AS median,
                max(total_mark)::float AS highest,
                min(total_mark)::float AS lowest
            FROM quiz_attempts WHERE quiz_id = ? AND NOT is_preview AND (?::bigint[] IS NULL OR user_id = ANY (?::bigint[]))
        SQL, [$quiz->id, $people, $people, $quiz->id, $people, $people]);

        $points = fn (?float $total): ?float => $total === null || $maxPoints === null ? null : $this->results->points($quiz, $total, $maxPoints);

        return new QuizSummaryData(
            running: $row->running,
            finished: $row->finished,
            toGrade: $row->to_grade,
            late: $row->late,
            average: $points($row->average),
            median: $points($row->median),
            highest: $points($row->highest),
            lowest: $points($row->lowest),
        );
    }
}
