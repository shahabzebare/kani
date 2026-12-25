<?php

declare(strict_types=1);

namespace Modules\Reports\Enums;

/**
 * How long a student has to be away to count as inactive.
 */
enum QuietDays: int
{
    case Week = 7;
    case TwoWeeks = 14;
    case Month = 30;
    case TwoMonths = 60;
}
