<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * Which course total of a student is meant.
 */
enum TotalKind: string
{
    /** Only what has a mark counts. */
    case SoFar = 'so_far';
    /** What has no mark counts as 0. */
    case Final = 'final';
}
