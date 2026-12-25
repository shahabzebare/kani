<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Assignments\Data\ExtensionFormData;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentExtension;
use Modules\Assignments\Services\CampusClock;
use Modules\Assignments\Services\ExtensionChange;

/**
 * Gives students, or a group, a later due date. One that they have already is replaced.
 */
final readonly class SaveExtension
{
    public function __construct(
        private ExtensionChange $extensions,
        private CampusClock $clock,
    ) {}

    /**
     * @param  list<int>  $studentIds  students of the course. Empty for a group
     * @param  int|null  $groupId  a group of the course
     *
     * @throws ValidationException
     */
    public function handle(int $assignmentId, array $studentIds, ?int $groupId, ExtensionFormData $form, int $userId): void
    {
        $dueAt = $this->clock->read($form->dueAt);

        $this->extensions->make($assignmentId, $studentIds, $groupId, $userId, function (Assignment $assignment) use ($studentIds, $groupId, $form, $userId, $dueAt): void {
            $problem = match (true) {
                $assignment->due_at === null => 'no_due_date',
                $dueAt <= $assignment->due_at => 'not_later',
                default => null,
            };
            throw_if($problem !== null, ValidationException::withMessages(['dueAt' => __("assignments.extensions.{$problem}")]));

            AssignmentExtension::query()->upsert(
                array_map(fn (?int $studentId): array => [
                    'assignment_id' => $assignment->id,
                    'course_id' => $assignment->course_id,
                    'student_id' => $studentId,
                    'group_id' => $groupId,
                    'due_at' => $dueAt,
                    'reason' => mb_trim($form->reason),
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ], $groupId === null ? $studentIds : [null]),
                ['assignment_id', $groupId === null ? 'student_id' : 'group_id'],
                ['due_at', 'reason', 'updated_by', 'updated_at'],
            );
        });
    }
}
