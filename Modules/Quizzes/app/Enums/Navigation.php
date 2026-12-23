<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum Navigation: string
{
    case Free = 'free';
    case Sequential = 'sequential';
}
