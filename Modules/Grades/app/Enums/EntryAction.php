<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * What a teacher can do with one student's mark, besides typing it.
 */
enum EntryAction: string
{
    case Override = 'override';
    case ClearOverride = 'clear_override';
    case Exclude = 'exclude';
    case Include = 'include';
    case Withhold = 'withhold';
    case Unwithhold = 'unwithhold';
    case MarkAbsent = 'mark_absent';
    case ClearAbsent = 'clear_absent';
    case Feedback = 'feedback';

    /**
     * A lock freezes the mark. Whether the student sees it, and what the teacher writes, can still change.
     */
    public function changesMark(): bool
    {
        return ! in_array($this, [self::Withhold, self::Unwithhold, self::Feedback], true);
    }
}
