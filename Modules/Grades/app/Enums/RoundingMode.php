<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * How the official total of a course is rounded.
 */
enum RoundingMode: string
{
    case HalfUp = 'half_up';
    case HalfEven = 'half_even';
    case Floor = 'floor';
    case None = 'none';
}
