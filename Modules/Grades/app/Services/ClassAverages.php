<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Models\GradeResult;

/**
 * How the students who take part now did on average, without what is empty or excluded.
 */
final readonly class ClassAverages
{
    public function __construct(
        private Roster $roster,
        private Percent $percent,
    ) {}

    /**
     * @param  list<int>|null  $within  limits the class to the people of a group
     * @return array{items: array<int, string>, categories: array<int, string>} points of each column and percentage of each category, keyed by id
     */
    public function of(int $courseId, ?array $within): array
    {
        $students = $this->roster->activeIds($courseId, $within);
        $effective = EffectiveMark::SQL;
        $averages = ['items' => [], 'categories' => []];

        $columns = DB::table('grade_entries')->join('grade_items', 'grade_items.id', '=', 'grade_entries.grade_item_id')
            ->where('grade_items.course_id', $courseId)->whereNull('grade_items.deleted_at')
            ->where('is_excluded', false)->whereIntegerInRaw('user_id', $students)
            ->groupBy('grade_item_id')
            ->selectRaw("grade_item_id AS id, avg(CASE WHEN locked_at IS NULL THEN {$effective} ELSE locked_points END)::text AS average")
            ->pluck('average', 'id');
        $categories = GradeResult::query()->totals($courseId, $students, Audience::Staff)
            ->groupBy('category_id')->selectRaw('category_id AS id, avg(running_fraction)::text AS average')->toBase()->pluck('average', 'id');

        foreach ($columns as $id => $average) {
            if (is_string($average)) {
                $averages['items'][(int) $id] = Decimal::short(Decimal::text(Decimal::of($average), 2));
            }
        }

        foreach ($categories as $id => $average) {
            if (is_string($average)) {
                $averages['categories'][(int) $id] = (string) $this->percent->of($average);
            }
        }

        return $averages;
    }
}
