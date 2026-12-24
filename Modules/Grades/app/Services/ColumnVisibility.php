<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Support\Collection;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * Whether students may see a column. Every category around it must be released too.
 */
final readonly class ColumnVisibility
{
    public function isShown(GradeItem $item): bool
    {
        return $this->shown([$item]) !== [];
    }

    /**
     * @param  list<GradeItem>  $items
     * @return list<int> ids of the columns students may see
     */
    public function shown(array $items): array
    {
        $courseIds = array_values(array_unique(array_map(fn (GradeItem $item): int => $item->course_id, $items)));
        $categories = GradeCategory::query()->whereIntegerInRaw('course_id', $courseIds)->whereNull('deleted_at')->get()->keyBy('id');

        return array_values(array_map(
            fn (GradeItem $item): int => $item->id,
            array_filter($items, fn (GradeItem $item): bool => $this->isReleased($item, $categories)),
        ));
    }

    /**
     * @param  Collection<int, GradeCategory>  $categories
     */
    public function isReleased(GradeItem $item, Collection $categories): bool
    {
        if ($item->release_state !== ReleaseState::Released) {
            return false;
        }

        for ($category = $categories->get($item->category_id); $category !== null; $category = $categories->get($category->parent_id)) {
            if ($category->release_state !== ReleaseState::Released) {
                return false;
            }
        }

        return true;
    }
}
