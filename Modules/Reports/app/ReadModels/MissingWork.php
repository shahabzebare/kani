<?php

declare(strict_types=1);

namespace Modules\Reports\ReadModels;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Assignments\Contracts\OwnDueDates;
use Modules\Quizzes\Contracts\OwnClosingTimes;
use Modules\Reports\Data\ActivityOptionData;
use Modules\Reports\Data\CourseMissingData;
use Modules\Reports\Data\MissingItemData;
use Modules\Reports\Data\MissingStudentData;
use Modules\Reports\Enums\MissingState;

/**
 * Who hasn't handed in what. An assignment counts as handed in when it is submitted or graded, a quiz when an attempt
 * is finished. Work that students can't see or hand in is left out, and so are students who are excused from it in the
 * gradebook. Whether a date has passed is asked for each student, because some have other times than the class.
 */
final readonly class MissingWork
{
    /**
     * {courses} selects course ids, {own} the dates of students who have others than the class, {when} chooses the work
     * and {passed} says which of those dates count. "free" are the students from whom an activity isn't expected.
     */
    private const string PARTS = <<<'SQL'
        WITH chosen AS MATERIALIZED ({courses}),
        member AS MATERIALIZED (
            SELECT m.course_id, m.user_id
            FROM course_members AS m JOIN chosen ON chosen.id = m.course_id
            WHERE m.role = 'student' AND m.status = 'active' AND coalesce(m.starts_at <= now(), true) AND coalesce(m.ends_at > now(), true)
        ),
        own AS MATERIALIZED ({own}),
        work AS MATERIALIZED (
            SELECT part.id, part.course_id, part.type, i.title, part.due_at
            FROM (
                SELECT id, course_id, type, opens_at, due_at FROM assignments WHERE accepts_files OR accepts_text
                UNION ALL
                SELECT id, course_id, type, opens_at, closes_at FROM quizzes
            ) AS part
            JOIN chosen ON chosen.id = part.course_id
            JOIN content_items AS i ON i.id = part.id
            JOIN course_sections AS s ON s.id = i.section_id
            WHERE i.is_visible AND i.deleted_at IS NULL AND s.is_visible AND s.deleted_at IS NULL AND {when}
        ),
        free AS MATERIALIZED (
            SELECT work.course_id, work.id, e.user_id
            FROM work
            JOIN grade_items AS g ON g.content_item_id = work.id
            JOIN grade_entries AS e ON e.grade_item_id = g.id
            WHERE e.is_excluded
            UNION
            SELECT work.course_id, work.id, member.user_id
            FROM work
            JOIN member ON member.course_id = work.course_id
            LEFT JOIN own ON own.id = work.id AND own.user_id = member.user_id
            WHERE work.id IN (SELECT id FROM own) AND ({passed}) IS NOT TRUE
        ),
        missing AS (
            SELECT member.course_id, member.user_id, work.id, work.title, work.due_at,
                CASE s.status WHEN 'draft' THEN 'draft' WHEN 'reopened' THEN 'returned' ELSE 'nothing' END AS state
            FROM member
            JOIN work ON work.course_id = member.course_id AND work.type = 'assignment'
            LEFT JOIN assignment_submissions AS s ON s.assignment_id = work.id AND s.student_id = member.user_id AND s.is_latest
            LEFT JOIN assignment_grades AS g ON g.submission_id = s.id
            WHERE s.status IS DISTINCT FROM 'submitted' AND g.graded_at IS NULL
                AND NOT EXISTS (SELECT FROM free WHERE free.id = work.id AND free.user_id = member.user_id)
            UNION ALL
            SELECT member.course_id, member.user_id, work.id, work.title, work.due_at,
                CASE WHEN EXISTS (SELECT FROM quiz_attempts AS t WHERE t.quiz_id = work.id AND t.user_id = member.user_id AND NOT t.is_preview) THEN 'started' ELSE 'nothing' END
            FROM member
            JOIN work ON work.course_id = member.course_id AND work.type = 'quiz'
            WHERE NOT EXISTS (SELECT FROM quiz_attempts AS t WHERE t.quiz_id = work.id AND t.user_id = member.user_id AND NOT t.is_preview AND t.state IN ('submitted', 'needs_grading', 'graded'))
                AND NOT EXISTS (SELECT FROM free WHERE free.id = work.id AND free.user_id = member.user_id)
        )
        SQL;

    /** Due for the class or for one student. */
    private const string IS_DUE = '(part.due_at < ? OR part.id IN (SELECT id FROM own WHERE due_at < ?))';

    private const string HAS_PASSED = 'CASE WHEN own.id IS NULL THEN work.due_at ELSE own.due_at END < ?';

    private const string IS_OPEN = 'coalesce(part.opens_at <= ?, true)';

    public function __construct(private CourseSets $courses, private OwnDueDates $dueDates, private OwnClosingTimes $closingTimes) {}

    /**
     * Everything in a course that students can hand in now or could before.
     *
     * @return list<ActivityOptionData> by date, those without one last
     */
    public function activities(int $courseId): array
    {
        /** @var list<object{id: int, type: string, title: string, due_at: string|null, missing: int}> $rows */
        $rows = $this->select($this->courses->one($courseId), self::IS_OPEN, 'true', [now()], <<<'SQL'
            SELECT work.id, work.type, work.title, work.due_at, count(missing.id) AS missing
            FROM work LEFT JOIN missing ON missing.id = work.id
            GROUP BY work.id, work.type, work.title, work.due_at
            ORDER BY work.due_at NULLS LAST, work.id
            SQL);

        return array_map(function (object $row): ActivityOptionData {
            $dueAt = $row->due_at === null ? null : CarbonImmutable::parse($row->due_at);

            return new ActivityOptionData($row->id, $row->type, $row->title, $dueAt?->toIso8601String(), $dueAt?->isPast() === true, $row->missing);
        }, $rows);
    }

    /**
     * The students of a course who miss something, those who miss the most first.
     *
     * @param  int|null  $itemId  one activity, due or not. Null for everything whose date has passed
     * @param  int|null  $limit  null for all
     * @return array{rows: list<MissingStudentData>, total: int}
     */
    public function students(int $courseId, ?int $itemId, ?int $limit = null, int $offset = 0): array
    {
        [$when, $passed, $bindings] = $itemId === null ? [self::IS_DUE, self::HAS_PASSED, [now(), now(), now()]] : [self::IS_OPEN.' AND part.id = ?', 'true', [now(), $itemId]];

        /** @var list<object{user_id: int, total: int, items: string}> $rows */
        $rows = $this->select($this->courses->one($courseId), $when, $passed, $bindings, <<<'SQL'
            SELECT missing.user_id, count(*) OVER () AS total,
                json_agg(json_build_object('id', missing.id, 'title', missing.title, 'state', missing.state) ORDER BY missing.due_at, missing.id) AS items
            FROM missing JOIN users AS u ON u.id = missing.user_id
            GROUP BY missing.user_id, u.id
            ORDER BY count(*) DESC, u.given_name COLLATE "und-x-icu", u.father_name COLLATE "und-x-icu", u.grandfather_name COLLATE "und-x-icu", u.family_name COLLATE "und-x-icu", u.id
            LIMIT ? OFFSET ?
            SQL, [$limit, $offset]);

        return ['total' => $rows[0]->total ?? 0, 'rows' => array_map(function (object $row): MissingStudentData {
            /** @var list<array{id: int, title: string, state: string}> $items */
            $items = json_decode($row->items, true, flags: JSON_THROW_ON_ERROR);

            return new MissingStudentData($row->user_id, array_map(fn (array $item): MissingItemData => new MissingItemData($item['id'], $item['title'], MissingState::from($item['state'])), $items));
        }, $rows)];
    }

    /**
     * Each course with work whose date has passed, the largest share that is missing first.
     *
     * @return list<CourseMissingData>
     */
    public function byCourse(Builder $courses): array
    {
        /** @var list<object{id: int, code: string, title: string, students: int, activities: int, expected: int, missing: int, behind: int}> $rows */
        $rows = $this->select($courses, self::IS_DUE, self::HAS_PASSED, [now(), now(), now()], <<<'SQL'
            SELECT course.id, course.code, course.title, class.students, tasks.activities,
                class.students * tasks.activities - coalesce(spared.pairs, 0) AS expected, coalesce(gap.missing, 0) AS missing, coalesce(gap.behind, 0) AS behind
            FROM courses AS course
            JOIN (SELECT course_id, count(*) AS students FROM member GROUP BY course_id) AS class ON class.course_id = course.id
            JOIN (SELECT course_id, count(*) AS activities FROM work GROUP BY course_id) AS tasks ON tasks.course_id = course.id
            LEFT JOIN (SELECT course_id, count(*) AS pairs FROM free JOIN member USING (course_id, user_id) GROUP BY course_id) AS spared ON spared.course_id = course.id
            LEFT JOIN (SELECT course_id, count(*) AS missing, count(DISTINCT user_id) AS behind FROM missing GROUP BY course_id) AS gap ON gap.course_id = course.id
            ORDER BY coalesce(gap.missing, 0)::float / greatest(class.students * tasks.activities - coalesce(spared.pairs, 0), 1) DESC, course.code
            SQL);

        return array_map(fn (object $row): CourseMissingData => new CourseMissingData($row->id, $row->code, $row->title, $row->students, $row->activities, $row->expected, $row->missing, $row->behind), $rows);
    }

    /**
     * @param  list<mixed>  $dates  bindings of the two conditions
     * @param  list<mixed>  $bindings
     * @return array<mixed>
     */
    private function select(Builder $courses, string $when, string $passed, array $dates, string $select, array $bindings = []): array
    {
        $chosen = DB::table('chosen')->select('id');
        $own = $this->dueDates->inCourses($chosen)->unionAll($this->closingTimes->inCourses($chosen));
        $parts = strtr(self::PARTS, ['{courses}' => $courses->toSql(), '{own}' => $own->toSql(), '{when}' => $when, '{passed}' => $passed]);

        return DB::select("{$parts} {$select}", [...$courses->getBindings(), ...$own->getBindings(), ...$dates, ...$bindings]);
    }
}
