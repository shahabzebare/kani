<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Modules\Assignments\Models\AssignmentParticipantState;

/**
 * Stops students from changing or submitting their work, or lets them again.
 */
final readonly class SetSubmissionsLocked
{
    /**
     * @param  list<int>  $studentIds
     */
    public function handle(int $assignmentId, array $studentIds, bool $locked, int $userId): void
    {
        AssignmentParticipantState::query()->upsert(
            array_map(fn (int $studentId): array => [
                'assignment_id' => $assignmentId,
                'student_id' => $studentId,
                'locked_at' => $locked ? now() : null,
                'locked_by' => $locked ? $userId : null,
            ], $studentIds),
            ['assignment_id', 'student_id'],
            ['locked_at', 'locked_by'],
        );
    }
}
