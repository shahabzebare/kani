<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum GradeMethod: string
{
    case Highest = 'highest';
    case Average = 'average';
    case First = 'first';
    case Last = 'last';
}
