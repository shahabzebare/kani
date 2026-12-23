<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;

/**
 * Which of the marks in a cell counts.
 */
final readonly class EffectiveMark
{
    /**
     * What a locked column froze, else 0 for an absent student, else the override, else what the teacher or the
     * activity gave.
     */
    public function points(GradeEntry $entry, bool $isLocked): ?string
    {
        return match (true) {
            $isLocked => $entry->locked_points,
            $entry->mark_flag !== null => '0.000',
            default => $entry->override_points ?? $entry->manual_points ?? $entry->activity_points,
        };
    }

    /**
     * Whether the student may see the mark once the column is released. The activity decides that for its own marks.
     */
    public function isReleased(GradeEntry $entry, GradeItem $item): bool
    {
        return $item->content_item_id === null
            // The raw value: turning every timestamp of a class into a date would take longer than the calculation.
            || $entry->getRawOriginal('activity_released_at') !== null
            // Nothing of the activity is waiting: the teacher gave this mark in the gradebook.
            || $entry->activity_points === null;
    }
}
