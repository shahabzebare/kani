<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * What the grade history keeps of a column or category.
 */
final readonly class ColumnFacts
{
    /**
     * @return array<string, mixed>
     */
    public function of(GradeCategory|GradeItem $part): array
    {
        return $part instanceof GradeItem
            ? $part->only(['name', 'category_id', 'max_points', 'pass_points', 'weight', 'code', 'is_extra_credit', 'counts_towards_total', 'lock_at'])
            : $part->only(['name', 'parent_id', 'aggregation', 'weight', 'drop_lowest']);
    }

    /**
     * Only what is different.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{array<string, mixed>, array<string, mixed>}
     */
    public function difference(array $before, array $after): array
    {
        $changed = array_filter($after, fn (mixed $value, string $key): bool => json_encode($value) !== json_encode($before[$key] ?? null), ARRAY_FILTER_USE_BOTH);

        return [array_intersect_key($before, $changed), $changed];
    }
}
