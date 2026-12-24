<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

/**
 * Where one student's work stands, for the people who grade it.
 */
enum GradingStatus: string
{
    case NeedsGrading = 'needs_grading';
    case Graded = 'graded';
    case Draft = 'draft';
    case NotSubmitted = 'not_submitted';
}
