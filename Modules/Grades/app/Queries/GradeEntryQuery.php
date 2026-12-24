<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Models\GradeEntry;

/**
 * @extends Builder<GradeEntry>
 */
final class GradeEntryQuery extends Builder
{
    /**
     * @param  list<int>  $itemIds
     */
    public function inColumns(array $itemIds): self
    {
        return $this->whereIntegerInRaw('grade_item_id', $itemIds);
    }

    /**
     * @param  list<int>  $userIds
     */
    public function ofStudents(array $userIds): self
    {
        return $this->whereIntegerInRaw('user_id', $userIds);
    }
}
