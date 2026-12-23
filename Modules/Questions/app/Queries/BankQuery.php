<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\Bank;

/**
 * @extends Builder<Bank>
 */
final class BankQuery extends Builder
{
    public function ofCourse(int $courseId): self
    {
        return $this->where('course_id', $courseId);
    }
}
