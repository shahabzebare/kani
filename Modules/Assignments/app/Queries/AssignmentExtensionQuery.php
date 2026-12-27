<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\AssignmentExtension;

/**
 * @extends Builder<AssignmentExtension>
 */
final class AssignmentExtensionQuery extends Builder
{
    public function ofAssignment(int $assignmentId): self
    {
        return $this->where('assignment_id', $assignmentId);
    }

    /**
     * The assignments of a course that a group has more time for.
     *
     * @return list<int>
     */
    public function assignmentIdsOfGroup(int $courseId, int $groupId): array
    {
        $extensions = $this->where('course_id', $courseId)->where('group_id', $groupId)->orderBy('assignment_id')->get(['assignment_id']);

        return array_values(array_map(fn (AssignmentExtension $extension): int => $extension->assignment_id, $extensions->all()));
    }
}
