<?php

declare(strict_types=1);

namespace Modules\Grades\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Grades\Models\GradeCategory;

/**
 * @extends Builder<GradeCategory>
 */
final class GradeCategoryQuery extends Builder
{
    public function inCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId)->whereNull('deleted_at');
    }

    public function root(int $courseId): self
    {
        return $this->inCourse($courseId)->whereNull('parent_id');
    }
}
