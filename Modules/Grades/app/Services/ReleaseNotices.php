<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Events\MarksReleased;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;

/**
 * Tells the rest of Kani which students can see a mark that they couldn't see before.
 */
final readonly class ReleaseNotices
{
    public function __construct(
        private ColumnVisibility $visibility,
        private EffectiveMark $effective,
    ) {}

    /**
     * These students got a mark in one column.
     *
     * @param  list<int>  $userIds
     */
    public function marks(GradeItem $item, array $userIds): void
    {
        if ($userIds !== [] && $this->visibility->isShown($item)) {
            event(new MarksReleased($item->course_id, $item->id, $item->content_item_id, $userIds));
        }
    }

    /**
     * These columns came into view with all their marks.
     *
     * @param  list<GradeItem>  $items
     */
    public function columns(array $items): void
    {
        $students = [];
        $byId = array_column($items, null, 'id');

        foreach (GradeEntry::query()->inColumns(array_keys($byId))->orderBy('user_id')->get() as $entry) {
            if ($this->effective->isVisible($entry, $byId[$entry->grade_item_id])) {
                $students[$entry->grade_item_id][] = $entry->user_id;
            }
        }

        foreach ($students as $itemId => $userIds) {
            event(new MarksReleased($byId[$itemId]->course_id, $itemId, $byId[$itemId]->content_item_id, $userIds));
        }
    }
}
