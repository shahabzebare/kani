<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

/**
 * Whether students see a grade when it is saved or when the teacher releases it.
 */
enum GradeReleaseMode: string
{
    case Immediate = 'immediate';
    case Manual = 'manual';
}
