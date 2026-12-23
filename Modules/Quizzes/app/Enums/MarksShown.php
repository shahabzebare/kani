<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum MarksShown: string
{
    case Hidden = 'hidden';
    case MaxOnly = 'max_only';
    case Shown = 'mark_and_max';
}
