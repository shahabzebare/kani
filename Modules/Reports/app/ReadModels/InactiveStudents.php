<?php

declare(strict_types=1);

namespace Modules\Reports\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Reports\Data\InactiveStudentData;

/**
 * Students who did nothing in any of their courses for a while: they didn't open a course page, save or hand in work,
 * take a quiz or write in a discussion. Kani records these things for other reasons already, and nothing is recorded
 * for this list.
 *
 * Somebody who joined later than that, or whose courses all started later, isn't listed.
 */
final readonly class InactiveStudents
{
    private const string SQL = <<<'SQL'
        WITH chosen AS MATERIALIZED ({courses}),
        -- Most students opened a course page lately, so only the others are looked up in the larger tables.
        quiet AS MATERIALIZED (
            SELECT m.user_id, array_agg(m.course_id) AS courses, max(m.last_accessed_at) AS opened_at
            FROM course_members AS m
            JOIN chosen ON chosen.id = m.course_id
            JOIN courses AS c ON c.id = m.course_id
            WHERE m.role = 'student' AND m.status = 'active' AND coalesce(m.starts_at <= now(), true) AND coalesce(m.ends_at > now(), true)
            GROUP BY m.user_id
            HAVING min(greatest(m.created_at, m.starts_at, c.starts_at)) < ? AND coalesce(max(m.last_accessed_at) < ?, true)
        ),
        seen AS (
            SELECT quiet.user_id, cardinality(quiet.courses) AS courses, greatest(quiet.opened_at, work.at, quiz.at, post.at) AS last_at
            FROM quiet
            CROSS JOIN LATERAL (
                SELECT max(greatest(s.first_saved_at, s.submitted_at, CASE WHEN s.status = 'draft' THEN s.updated_at END)) AS at
                FROM assignment_submissions AS s JOIN assignments AS a ON a.id = s.assignment_id
                WHERE s.student_id = quiet.user_id AND a.course_id = ANY (quiet.courses)
            ) AS work
            CROSS JOIN LATERAL (
                SELECT max(greatest(t.started_at, t.last_saved_at, t.submit_received_at)) AS at
                FROM quiz_attempts AS t JOIN quizzes AS q ON q.id = t.quiz_id
                WHERE t.user_id = quiet.user_id AND NOT t.is_preview AND q.course_id = ANY (quiet.courses)
            ) AS quiz
            CROSS JOIN LATERAL (
                SELECT max(p.created_at) AS at
                FROM discussion_posts AS p JOIN discussion_threads AS d ON d.id = p.thread_id JOIN content_items AS i ON i.id = d.board_id
                WHERE p.author_id = quiet.user_id AND i.course_id = ANY (quiet.courses)
            ) AS post
        )
        SELECT seen.user_id, u.home_org_unit_id, seen.last_at, seen.courses, count(*) OVER () AS total
        FROM seen JOIN users AS u ON u.id = seen.user_id
        WHERE coalesce(seen.last_at < ?, true) AND u.status IN ('active', 'pending')
        ORDER BY seen.last_at NULLS FIRST, u.given_name COLLATE "und-x-icu", u.father_name COLLATE "und-x-icu", u.id
        LIMIT ? OFFSET ?
        SQL;

    /**
     * Those who never did anything come first, then those who have been away the longest.
     *
     * @param  int|null  $limit  null for all
     * @return array{rows: list<InactiveStudentData>, total: int}
     */
    public function since(CarbonImmutable $since, Builder $courses, ?int $limit = null, int $offset = 0): array
    {
        /** @var list<object{user_id: int, home_org_unit_id: int|null, last_at: string|null, courses: int, total: int}> $rows */
        $rows = DB::select(strtr(self::SQL, ['{courses}' => $courses->toSql()]), [...$courses->getBindings(), $since, $since, $since, $limit, $offset]);

        return ['total' => $rows[0]->total ?? 0, 'rows' => array_map(fn (object $row): InactiveStudentData => new InactiveStudentData(
            $row->user_id,
            $row->home_org_unit_id,
            $row->last_at === null ? null : CarbonImmutable::parse($row->last_at)->toIso8601String(),
            $row->courses,
        ), $rows)];
    }
}
