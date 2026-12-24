<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * What happens to the marks of a column when its maximum changes: 6 of 10 stays 6 points, or becomes 12 of 20.
 */
enum MaxChange: string
{
    case Keep = 'keep';
    case Rescale = 'rescale';
}
