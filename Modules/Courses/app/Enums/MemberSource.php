<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * Where a membership comes from. A person can be added by hand and by the student system at the same time.
 */
enum MemberSource: string
{
    case Manual = 'manual';
    case SelfEnrolment = 'self';
    case Csv = 'csv';
    case Sis = 'sis';
}
