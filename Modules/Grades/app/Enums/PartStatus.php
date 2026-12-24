<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * What a column or category did in the total around it.
 */
enum PartStatus: string
{
    case Used = 'used';
    case Empty = 'empty';
    case Excluded = 'excluded';
    case Dropped = 'dropped';
    case NotCounted = 'not_counted';
    case Unreleased = 'unreleased';
}
