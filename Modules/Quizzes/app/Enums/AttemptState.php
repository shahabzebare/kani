<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum AttemptState: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case NeedsGrading = 'needs_grading';
    case Graded = 'graded';
}
