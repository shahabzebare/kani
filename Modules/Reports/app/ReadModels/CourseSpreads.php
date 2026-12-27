<?php

declare(strict_types=1);

namespace Modules\Reports\ReadModels;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Grades\Enums\TotalKind;
use Modules\Reports\Data\CourseSpreadData;

/**
 * The totals of many courses at once, from what the gradebook has calculated already. One course is ClassMarks' work.
 */
final readonly class CourseSpreads
{
    /**
     * A total so far has no official percentage of its own, so it is rounded here as the gradebook rounds the final one.
     */
    private const string ROUNDED = <<<'SQL'
        CASE scheme.rounding_mode
            WHEN 'half_up' THEN round(r.running_fraction * 100, scheme.rounding_decimals)
            WHEN 'floor' THEN trunc(r.running_fraction * 100, scheme.rounding_decimals)
            WHEN 'none' THEN trunc(r.running_fraction * 100, 4)
            WHEN 'half_even' THEN CASE
                WHEN mod(r.running_fraction * 100 * power(10::numeric, scheme.rounding_decimals), 1) = 0.5
                THEN 2 * round(r.running_fraction * 50 * power(10::numeric, scheme.rounding_decimals)) / power(10::numeric, scheme.rounding_decimals)
                ELSE round(r.running_fraction * 100, scheme.rounding_decimals)
            END
        END
        SQL;

    /**
     * Each course where somebody has a mark, the lowest average first.
     *
     * @return list<CourseSpreadData>
     */
    public function byCourse(Builder $courses, TotalKind $kind): array
    {
        [$fraction, $isPass] = $kind === TotalKind::SoFar
            ? ['r.running_fraction', self::ROUNDED.' >= book.pass_percent']
            : ['r.final_fraction', 'r.is_pass'];

        /** @var list<object{id: int, code: string, title: string, students: int, marked: int, average: float, median: float, passed: int|null}> $rows */
        $rows = DB::select(<<<SQL
            WITH chosen AS MATERIALIZED ({$courses->toSql()})
            SELECT course.id, course.code, course.title, count(*) AS students, count({$fraction}) AS marked,
                avg({$fraction} * 100)::float AS average,
                percentile_cont(0.5) WITHIN GROUP (ORDER BY ({$fraction} * 100)::float) AS median,
                CASE WHEN book.pass_percent IS NOT NULL THEN count(*) FILTER (WHERE {$isPass}) END AS passed
            FROM chosen
            JOIN courses AS course ON course.id = chosen.id
            JOIN gradebooks AS book ON book.course_id = course.id
            JOIN letter_schemes AS scheme ON scheme.id = coalesce(book.letter_scheme_id, (SELECT id FROM letter_schemes WHERE is_default))
            JOIN grade_categories AS root ON root.course_id = course.id AND root.parent_id IS NULL AND root.deleted_at IS NULL
            JOIN course_members AS m ON m.course_id = course.id
            LEFT JOIN grade_results AS r ON r.course_id = course.id AND r.user_id = m.user_id AND r.category_id = root.id AND r.audience = 'staff'
            WHERE m.role = 'student' AND m.status = 'active' AND coalesce(m.starts_at <= now(), true) AND coalesce(m.ends_at > now(), true)
            GROUP BY course.id, book.course_id
            HAVING count({$fraction}) > 0
            ORDER BY average, course.code
            SQL, $courses->getBindings());

        return array_map(fn (object $row): CourseSpreadData => new CourseSpreadData($row->id, $row->code, $row->title, $row->students, $row->marked, $row->average, $row->median, $row->passed), $rows);
    }
}
