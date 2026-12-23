<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Models\GradeItem;

/**
 * @extends Builder<GradeItem>
 */
final class GradeItemQuery extends Builder
{
    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId)->notDeleted();
    }

    public function notDeleted(): self
    {
        return $this->whereNull('deleted_at');
    }

    /**
     * The columns of these activities, removed ones included.
     *
     * @param  list<int>  $contentItemIds
     */
    public function ofActivities(array $contentItemIds): self
    {
        return $this->whereIntegerInRaw('content_item_id', $contentItemIds)->where('item_key', 'main');
    }

    public function nextPosition(int $categoryId): int
    {
        $last = $this->where('category_id', $categoryId)->notDeleted()->orderByDesc('position')->first(['position']);

        return $last instanceof GradeItem ? $last->position + 1 : 0;
    }
}
