<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * How a student stands with one activity.
 */
enum DeadlineStatus: string
{
    case Open = 'open';
    /** Started and not handed in, such as a running quiz. */
    case InProgress = 'in_progress';
    /** The due date has passed and the work is still accepted. */
    case Overdue = 'overdue';
    case Submitted = 'submitted';
    /** Has a released grade without anything handed in, such as for work on paper. */
    case Graded = 'graded';
    /** Nothing was handed in, and it is no longer possible. */
    case Missed = 'missed';

    public function needsStudent(): bool
    {
        return in_array($this, [self::Open, self::InProgress, self::Overdue], true);
    }
}
