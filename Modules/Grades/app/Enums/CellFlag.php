<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * What a teacher should know about one mark at a glance.
 */
enum CellFlag: string
{
    case Override = 'override';
    /** The activity gave another mark after the teacher overrode it. */
    case ActivityChanged = 'activity_changed';
    case Excluded = 'excluded';
    case Absent = 'absent';
    case Withheld = 'withheld';
    case Dropped = 'dropped';
    case BelowPass = 'below_pass';
    /** The activity may still change this mark. */
    case Provisional = 'provisional';
    case Feedback = 'feedback';
}
