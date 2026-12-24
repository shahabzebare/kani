<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\AssignmentParticipantState;

/**
 * @extends Builder<AssignmentParticipantState>
 */
final class AssignmentParticipantStateQuery extends Builder
{
    public function isLocked(int $assignmentId, int $studentId): bool
    {
        return $this->lockedAmong($assignmentId, [$studentId]) !== [];
    }

    /**
     * @param  list<int>  $studentIds
     * @return list<int> the students whose submission is locked
     */
    public function lockedAmong(int $assignmentId, array $studentIds): array
    {
        $states = $this->where('assignment_id', $assignmentId)
            ->whereIntegerInRaw('student_id', $studentIds)
            ->whereNotNull('locked_at')
            ->get(['student_id']);

        return array_values(array_map(fn (AssignmentParticipantState $state): int => $state->student_id, $states->all()));
    }
}
