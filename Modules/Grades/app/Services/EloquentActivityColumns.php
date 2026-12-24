<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Actions\CopyActivityColumn;
use Modules\Grades\Actions\PurgeActivityColumns;
use Modules\Grades\Actions\SaveActivityColumn;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Data\ActivityColumnData;
use Modules\Grades\Data\GradeColumnData;
use Modules\Grades\Models\GradeItem;

final readonly class EloquentActivityColumns implements ActivityColumns
{
    public function __construct(
        private SaveActivityColumn $saveColumn,
        private CopyActivityColumn $copyColumn,
        private PurgeActivityColumns $purgeColumns,
        private Gradebooks $gradebooks,
        private CategoryTree $categories,
        private ColumnVisibility $visibility,
    ) {}

    public function save(int $contentItemId, int $courseId, ?ActivityColumnData $column, ?int $actorId): void
    {
        $this->saveColumn->handle($contentItemId, $courseId, $column, $actorId);
    }

    public function findMany(array $contentItemIds): array
    {
        $items = array_values(GradeItem::query()->ofActivities($contentItemIds)->notDeleted()->get()->all());

        if ($items === []) {
            return [];
        }

        $shown = $this->visibility->shown($items);
        $columns = [];

        foreach ($items as $item) {
            $columns[(int) $item->content_item_id] = new GradeColumnData(
                gradeItemId: $item->id,
                contentItemId: (int) $item->content_item_id,
                courseId: $item->course_id,
                categoryId: $item->category_id,
                maxPoints: $item->max_points,
                passPoints: $item->pass_points,
                isLocked: $item->locked_at !== null,
                isShown: in_array($item->id, $shown, true),
            );
        }

        return $columns;
    }

    public function categories(int $courseId): array
    {
        $this->gradebooks->open($courseId);

        return $this->categories->options($courseId);
    }

    public function copy(int $fromContentItemId, int $toContentItemId): void
    {
        $this->copyColumn->handle($fromContentItemId, $toContentItemId);
    }

    public function purge(array $contentItemIds): void
    {
        $this->purgeColumns->handle($contentItemIds);
    }
}
