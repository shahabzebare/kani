<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * Whether students see a column. A scheduled one is released at its release time.
 */
enum ReleaseState: string
{
    case Hidden = 'hidden';
    case Scheduled = 'scheduled';
    case Released = 'released';
}
