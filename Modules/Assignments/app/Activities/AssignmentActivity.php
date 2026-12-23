<?php

declare(strict_types=1);

namespace Modules\Assignments\Activities;

use Modules\Assignments\Actions\DuplicateAssignment;
use Modules\Assignments\Actions\PurgeAssignments;
use Modules\Assignments\Models\Assignment;
use Modules\Courses\Contracts\ActivityType;
use Modules\Courses\Data\ActivityFactsData;
use Modules\Courses\Enums\ActivityGroup;
use Modules\Grades\Contracts\ActivityColumns;

final readonly class AssignmentActivity implements ActivityType
{
    public function __construct(
        private ActivityColumns $columns,
        private DuplicateAssignment $duplicateAssignment,
        private PurgeAssignments $purgeAssignments,
    ) {}

    public function key(): string
    {
        return 'assignment';
    }

    public function group(): ActivityGroup
    {
        return ActivityGroup::Activity;
    }

    public function icon(): string
    {
        return 'upload';
    }

    public function label(): string
    {
        return __('assignments.type.label');
    }

    public function description(): string
    {
        return __('assignments.type.about');
    }

    public function facts(array $itemIds): array
    {
        $columns = $this->columns->findMany($itemIds);
        $facts = [];

        foreach (Assignment::query()->whereKey($itemIds)->get(['id', 'opens_at', 'due_at', 'cutoff_at']) as $assignment) {
            $facts[$assignment->id] = new ActivityFactsData(
                opensAt: $assignment->opens_at,
                dueAt: $assignment->due_at,
                closesAt: $assignment->cutoff_at,
                points: isset($columns[$assignment->id]) ? (float) $columns[$assignment->id]->maxPoints : null,
            );
        }

        return $facts;
    }

    public function url(int $itemId): string
    {
        return route('assignments.show', $itemId, false);
    }

    public function editUrl(int $itemId): string
    {
        return route('assignments.edit', $itemId, false);
    }

    public function createUrl(int $sectionId): string
    {
        return route('assignments.create', $sectionId, false);
    }

    public function duplicate(int $fromItemId, int $toItemId, array $fileIds): void
    {
        $this->duplicateAssignment->handle($fromItemId, $toItemId, $fileIds);
    }

    public function purge(array $itemIds): void
    {
        $this->purgeAssignments->handle($itemIds);
    }
}
