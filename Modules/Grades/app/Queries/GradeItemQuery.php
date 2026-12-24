<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Enums\ReleaseState;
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

    /**
     * -1 when there is none.
     */
    public function lastPosition(): int
    {
        return $this->orderByDesc('position')->first(['position'])->position ?? -1;
    }

    public function due(): self
    {
        return $this->where('release_state', ReleaseState::Scheduled)->where('release_at', '<=', now());
    }

    public function dueToLock(): self
    {
        return $this->whereNull('locked_at')->where('lock_at', '<=', now());
    }
}
