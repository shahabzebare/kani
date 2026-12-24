<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\LatePenaltyPolicy;

/**
 * @extends Builder<LatePenaltyPolicy>
 */
final class LatePenaltyPolicyQuery extends Builder
{
    /**
     * The rules set for the whole university.
     */
    public function ofUniversity(): self
    {
        return $this->whereNull('org_unit_id')->whereNull('course_id')->whereNull('assignment_id');
    }

    /**
     * Everything that could apply to one place. The caller picks the nearest.
     *
     * @param  list<int>  $orgUnitIds  a unit and the units above it
     */
    public function around(?int $assignmentId, ?int $courseId, array $orgUnitIds): self
    {
        return $this->where(fn (self $query): self => $query
            ->orWhere(fn (self $university): self => $university->ofUniversity())
            ->orWhereIn('org_unit_id', $orgUnitIds)
            ->when($courseId !== null, fn (self $course): self => $course->orWhere('course_id', $courseId))
            ->when($assignmentId !== null, fn (self $assignment): self => $assignment->orWhere('assignment_id', $assignmentId)));
    }
}
