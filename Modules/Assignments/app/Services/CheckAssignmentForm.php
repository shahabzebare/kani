<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Validation\ValidationException;
use Modules\Assignments\Data\AssignmentFormData;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Models\AssignmentSubmission;

/**
 * The rules of the settings form that depend on more than one field, or on work and grades that exist already.
 */
final readonly class CheckAssignmentForm
{
    public function __construct(private CampusClock $clock) {}

    /**
     * @throws ValidationException
     */
    public function check(AssignmentFormData $form, ?Assignment $assignment): void
    {
        $errors = [...$this->dates($form), ...$this->points($form)];

        if ($assignment instanceof Assignment && $errors === []) {
            $errors = $this->existingWork($form, $assignment);
        }

        throw_if($errors !== [], ValidationException::withMessages($errors));
    }

    /**
     * Whether a teacher has to say what happens to the penalties of grades given already.
     */
    public function hasGrades(int $assignmentId): bool
    {
        return AssignmentGrade::query()->ofAssignment($assignmentId)->whereNotNull('points')->exists();
    }

    /**
     * "Press Submit" can't be switched on or off under students who have started.
     */
    public function hasWork(int $assignmentId): bool
    {
        return AssignmentSubmission::query()->where('assignment_id', $assignmentId)->exists();
    }

    /**
     * @return array<string, string>
     */
    private function dates(AssignmentFormData $form): array
    {
        // All three are "2027-01-03T23:59", which sorts like the moments themselves.
        $first = $form->dueAt ?? $form->opensAt;

        return array_filter([
            'dueAt' => $form->dueAt !== null && $form->opensAt !== null && $form->dueAt <= $form->opensAt ? __('assignments.form.due_before_open') : '',
            'cutoffAt' => $form->cutoffAt !== null && $first !== null && $form->cutoffAt < $first
                ? __($form->dueAt === null ? 'assignments.form.cutoff_before_open' : 'assignments.form.cutoff_before_due')
                : '',
        ], fn (string $text): bool => $text !== '');
    }

    /**
     * @return array<string, string>
     */
    private function points(AssignmentFormData $form): array
    {
        return array_filter([
            'passPoints' => $form->passPoints !== null && $form->passPoints > ($form->maxPoints ?? 0.0) ? __('assignments.form.pass_above_max') : '',
            'latePenalties' => $form->latePenalties && ($form->dueAt === null || $form->maxPoints === null) ? __('assignments.form.penalties_need') : '',
        ], fn (string $text): bool => $text !== '');
    }

    /**
     * @return array<string, string>
     */
    private function existingWork(AssignmentFormData $form, Assignment $assignment): array
    {
        if ($form->requireSubmit !== $assignment->require_submit && $this->hasWork($assignment->id)) {
            return ['requireSubmit' => __('assignments.form.submit_fixed')];
        }

        $highest = AssignmentGrade::query()->ofAssignment($assignment->id)->max('points');

        if (! is_numeric($highest)) {
            return [];
        }

        if ($form->maxPoints === null || $form->maxPoints < (float) $highest) {
            return ['maxPoints' => __('assignments.form.max_below_grades', ['points' => (string) (float) $highest])];
        }

        $changesLateness = $form->latePenalties !== $assignment->late_penalty_enabled
            || ($form->latePenalties && $form->dueAt !== $this->clock->write($assignment->due_at));

        return $changesLateness && $form->recalculate === null ? ['recalculate' => __('assignments.form.recalculate_needed')] : [];
    }
}
