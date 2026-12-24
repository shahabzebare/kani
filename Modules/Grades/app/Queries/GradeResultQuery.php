<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Enums\Audience;
use Modules\Grades\Models\GradeResult;

/**
 * @extends Builder<GradeResult>
 */
final class GradeResultQuery extends Builder
{
    /**
     * @param  list<int>  $userIds
     */
    public function totals(int $courseId, array $userIds, Audience $audience): self
    {
        return $this->where('course_id', $courseId)->whereIntegerInRaw('user_id', $userIds)->where('audience', $audience);
    }
}
