<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Assignments\Data\QuickGradeData;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Services\Gradebook;
use Modules\Assignments\Services\ReadPoints;

/**
 * Saves the grades typed into the grading table. A row that can't be saved doesn't stop the others.
 */
final readonly class SaveQuickGrades
{
    public function __construct(
        private SaveGrade $saveGrade,
        private ReadPoints $readPoints,
        private Gradebook $gradebook,
    ) {}

    /**
     * @param  list<QuickGradeData>  $rows
     * @return array<int, string> what went wrong, keyed by student id
     */
    public function handle(Assignment $assignment, array $rows, int $graderId): array
    {
        $maxPoints = $this->gradebook->maxPoints($assignment->id);
        $problems = [];

        foreach ($rows as $row) {
            try {
                $points = $this->readPoints->read($row->points, $maxPoints);
                $this->saveGrade->handle($assignment, $row->studentId, $row->version, $points, null, $assignment->notify_students_default, $graderId);
            } catch (ValidationException $exception) {
                $problems[$row->studentId] = $exception->getMessage();
            }
        }

        return $problems;
    }
}
