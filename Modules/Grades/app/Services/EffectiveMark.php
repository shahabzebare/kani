<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Models\GradeEntry;

/**
 * The mark that counts: what a locked column froze, else the override, else what the teacher or the activity gave.
 */
final readonly class EffectiveMark
{
    public function points(GradeEntry $entry, bool $isLocked): ?string
    {
        return $isLocked ? $entry->locked_points : $entry->override_points ?? $entry->manual_points ?? $entry->activity_points;
    }
}
