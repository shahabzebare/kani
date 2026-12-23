<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\AssignmentRowData;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\ReadModels\GradingQueue;
use Modules\Courses\Contracts\CourseContents;

/**
 * The assignments of a course, by due date.
 */
final readonly class CourseAssignments
{
    public const int PER_PAGE = 50;

    public function __construct(
        private CourseContents $contents,
        private GradingQueue $queue,
    ) {}

    /**
     * @return array{rows: list<AssignmentRowData>, total: int}
     */
    public function page(int $courseId, int $page): array
    {
        $assignments = Assignment::query()->where('course_id', $courseId)->orderByRaw('due_at nulls last')->orderBy('id')->get(['id', 'due_at'])->keyBy('id');
        // Leaves out what is in the recycle bin.
        $items = $this->contents->findMany(array_values(array_map(fn (Assignment $assignment): int => $assignment->id, $assignments->all())));
        $ids = array_values(array_filter($assignments->modelKeys(), fn (mixed $id): bool => is_int($id) && isset($items[$id])));
        $work = $this->queue->workOfCourse($courseId);
        $rows = [];

        foreach (array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE) as $id) {
            $rows[] = new AssignmentRowData(
                id: $id,
                title: $items[$id]->title,
                isVisible: $items[$id]->isVisible,
                dueAt: $assignments->get($id)?->due_at,
                submitted: $work[$id]->submitted ?? 0,
                needsGrading: $work[$id]->needsGrading ?? 0,
                url: route('assignments.submissions.index', $id, false),
            );
        }

        return ['rows' => $rows, 'total' => count($ids)];
    }
}
