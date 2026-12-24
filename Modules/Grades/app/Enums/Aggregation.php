<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * How a category turns its marks into one: by the weight a teacher gives each, or by adding up the points.
 */
enum Aggregation: string
{
    case Weighted = 'weighted';
    case Points = 'points';
}
