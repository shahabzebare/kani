<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

/**
 * Which submissions the course's graders hear about.
 */
enum NotifyGraders: string
{
    case None = 'none';
    case Late = 'late';
    case All = 'all';
}
