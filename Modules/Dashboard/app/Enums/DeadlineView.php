<?php

declare(strict_types=1);

namespace Modules\Dashboard\Enums;

/**
 * Which deadlines the page shows.
 */
enum DeadlineView: string
{
    case Overdue = 'overdue';
    case Week = 'week';
    case Month = 'month';
    /** Overdue ones and everything to come. */
    case All = 'all';
    case Past = 'past';
}
