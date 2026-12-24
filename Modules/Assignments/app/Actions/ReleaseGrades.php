<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Assignments\Events\GradesReleased;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Assignments\Queries\AssignmentGradeQuery;
use Modules\Assignments\Services\Gradebook;

/**
 * Shows students the grades and feedback they have got so far.
 */
final readonly class ReleaseGrades
{
    public function __construct(private Gradebook $gradebook) {}

    /**
     * @param  list<int>|null  $studentIds  null for everyone who has a grade
     * @return int how many were released
     */
    public function handle(Assignment $assignment, ?array $studentIds, int $userId): int
    {
        return DB::transaction(function () use ($assignment, $studentIds, $userId): int {
            $grades = AssignmentGrade::query()->ofAssignment($assignment->id)->unreleased()
                ->when($studentIds !== null, fn (AssignmentGradeQuery $query): AssignmentGradeQuery => $query->whereIntegerInRaw('student_id', $studentIds ?? []))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($grades->isEmpty()) {
                return 0;
            }

            $now = now()->toImmutable();
            AssignmentGrade::query()->whereIntegerInRaw('id', $grades->modelKeys())->update(['released_at' => $now, 'released_by' => $userId]);

            $released = array_values(array_map(fn (AssignmentGrade $grade): AssignmentGrade => $grade->fill(['released_at' => $now]), $grades->all()));
            $this->gradebook->write($assignment, $released, 'assignment', $userId);

            if ($assignment->notify_students_default) {
                event(new GradesReleased($assignment->course_id, $assignment->id, array_map(fn (AssignmentGrade $grade): int => $grade->student_id, $released), false));
            }

            return count($released);
        });
    }
}
