<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Illuminate\Validation\ValidationException;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\AssignmentGrade;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Grades\Data\ActivityMarkData;
use Modules\Grades\Data\GradebookMarkData;
use Modules\Grades\Data\GradeColumnData;
use Modules\Grades\Enums\ActivityMarkStatus;

/**
 * Everything this module asks the gradebook. An assignment's maximum is kept there and nowhere else.
 */
final readonly class Gradebook
{
    public function __construct(
        private ActivityColumns $columns,
        private ActivityMarks $marks,
    ) {}

    public function column(int $assignmentId): ?GradeColumnData
    {
        return $this->columns->findMany([$assignmentId])[$assignmentId] ?? null;
    }

    /**
     * @return float|null null for an assignment with feedback and no grade
     */
    public function maxPoints(int $assignmentId): ?float
    {
        $column = $this->column($assignmentId);

        return $column instanceof GradeColumnData ? (float) $column->maxPoints : null;
    }

    public function isLocked(int $assignmentId): bool
    {
        return $this->column($assignmentId)->isLocked ?? false;
    }

    /**
     * @throws ValidationException when the gradebook refuses the change
     */
    public function saveColumn(int $assignmentId, int $courseId, ?float $maxPoints, ?float $passPoints, ?int $categoryId, int $userId): void
    {
        $column = $maxPoints === null ? null : new ActivityColumnData($this->decimal($maxPoints), $passPoints === null ? null : $this->decimal($passPoints), $categoryId);

        $this->columns->save($assignmentId, $courseId, $column, $userId);
    }

    public function markOf(int $assignmentId, int $studentId): ?GradebookMarkData
    {
        return $this->marks->findMany($assignmentId, [$studentId])[$studentId] ?? null;
    }

    /**
     * Whether the gradebook lets a student see a grade that this module has released.
     */
    public function shows(int $assignmentId, int $studentId): bool
    {
        return ($this->column($assignmentId)->isShown ?? true) && ! ($this->markOf($assignmentId, $studentId)->isWithheld ?? false);
    }

    /**
     * Sends grades as they are now. Call it last in a transaction: the course's gradebook is locked until it ends.
     *
     * @param  list<AssignmentGrade>  $grades
     */
    public function write(Assignment $assignment, array $grades, string $source, ?int $userId): void
    {
        $this->marks->record($assignment->id, array_map(fn (AssignmentGrade $grade): ActivityMarkData => new ActivityMarkData(
            userId: $grade->student_id,
            points: $grade->final_points === null ? null : $this->decimal($grade->final_points),
            status: $grade->final_points === null ? ActivityMarkStatus::Pending : ActivityMarkStatus::Final,
            releasedAt: $grade->released_at,
        ), $grades), $source, $userId);
    }

    private function decimal(float $points): string
    {
        return number_format($points, 3, '.', '');
    }
}
