<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum MarkChangeKind: string
{
    case Manual = 'manual';
    case OverrideCleared = 'override_cleared';
    case Regrade = 'regrade';
    case LateAccepted = 'late_accepted';
}
