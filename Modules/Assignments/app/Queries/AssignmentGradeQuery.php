<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\AssignmentGrade;

/**
 * @extends Builder<AssignmentGrade>
 */
final class AssignmentGradeQuery extends Builder
{
    public function ofAssignment(int $assignmentId): self
    {
        return $this->where('assignment_id', $assignmentId);
    }

    /**
     * Graded, and the student can't see it yet.
     */
    public function unreleased(): self
    {
        return $this->whereNotNull('graded_at')->whereNull('released_at');
    }
}
