<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * The order of columns and categories inside a category. They share one row of positions.
 */
final readonly class Placement
{
    public function next(int $categoryId): int
    {
        $last = max(
            GradeItem::query()->where('category_id', $categoryId)->notDeleted()->lastPosition(),
            GradeCategory::query()->where('parent_id', $categoryId)->whereNull('deleted_at')->lastPosition(),
        );

        return $last + 1;
    }

    /**
     * Swaps a part with the one before or after it. At the end of the row nothing happens.
     *
     * @param  list<GradeCategory|GradeItem>  $siblings  in their order
     */
    public function move(array $siblings, GradeCategory|GradeItem $part, bool $up): void
    {
        $from = array_find_key($siblings, fn (GradeCategory|GradeItem $sibling): bool => $sibling->is($part));
        $to = $from + ($up ? -1 : 1);

        if ($from === null || ! isset($siblings[$to])) {
            return;
        }

        [$siblings[$from], $siblings[$to]] = [$siblings[$to], $siblings[$from]];

        // All of them, since positions may repeat or have gaps.
        foreach ($siblings as $position => $sibling) {
            $sibling->update(['position' => $position]);
        }
    }
}
