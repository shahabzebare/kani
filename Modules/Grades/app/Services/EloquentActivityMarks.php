<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Actions\RecordActivityMarks;
use Modules\Grades\Actions\ReleaseActivityMarks;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Data\GradebookMarkData;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;

final readonly class EloquentActivityMarks implements ActivityMarks
{
    public function __construct(
        private RecordActivityMarks $recordMarks,
        private ReleaseActivityMarks $releaseMarks,
        private EffectiveMark $effective,
    ) {}

    public function record(int $contentItemId, array $marks, string $source, ?int $actorId): void
    {
        $this->recordMarks->handle($contentItemId, $marks, $source, $actorId);
    }

    public function release(int $contentItemId, ?array $userIds, string $source, ?int $actorId): void
    {
        $this->releaseMarks->handle($contentItemId, $userIds, true, $source, $actorId);
    }

    public function unrelease(int $contentItemId, ?array $userIds, string $source, ?int $actorId): void
    {
        $this->releaseMarks->handle($contentItemId, $userIds, false, $source, $actorId);
    }

    public function findMany(int $contentItemId, array $userIds): array
    {
        $item = GradeItem::query()->ofActivities([$contentItemId])->notDeleted()->first();

        if (! $item instanceof GradeItem) {
            return [];
        }

        $marks = [];

        foreach (GradeEntry::query()->inColumns([$item->id])->ofStudents($userIds)->get() as $entry) {
            $marks[$entry->user_id] = new GradebookMarkData(
                userId: $entry->user_id,
                points: $this->effective->points($entry, $item->locked_at !== null),
                overridePoints: $entry->override_points,
                overrideReason: $entry->override_reason,
                isExcluded: $entry->is_excluded,
                isWithheld: $entry->is_withheld,
            );
        }

        return $marks;
    }
}
