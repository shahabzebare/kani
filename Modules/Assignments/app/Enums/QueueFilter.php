<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

enum QueueFilter: string
{
    case All = 'all';
    case NeedsGrading = 'needs_grading';
    case Late = 'late';
    case Graded = 'graded';
    case NotReleased = 'not_released';
    case NotSubmitted = 'not_submitted';
}
