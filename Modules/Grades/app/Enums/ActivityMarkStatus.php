<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * How far an activity is with a mark.
 */
enum ActivityMarkStatus: string
{
    case Pending = 'pending';
    case Provisional = 'provisional';
    case Final = 'final';
}
