<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\AssignmentSubmission;

/**
 * @extends Builder<AssignmentSubmission>
 */
final class AssignmentSubmissionQuery extends Builder
{
    /**
     * The current attempt of these students.
     *
     * @param  list<int>  $studentIds
     */
    public function latestOf(int $assignmentId, array $studentIds): self
    {
        return $this->where('assignment_id', $assignmentId)
            ->whereIntegerInRaw('student_id', $studentIds)
            ->where('is_latest', true);
    }

    /**
     * The student's current attempt, made when there is none, and locked until the transaction ends.
     */
    public function lockedFor(int $assignmentId, int $studentId): AssignmentSubmission
    {
        // Two requests may come at once. The second waits here for the first and then finds its row.
        AssignmentSubmission::query()->insertOrIgnore([
            'assignment_id' => $assignmentId,
            'student_id' => $studentId,
            'version' => 0,
        ]);

        return $this->latestOf($assignmentId, [$studentId])->lockForUpdate()->firstOrFail();
    }
}
