<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * Whom to give access, out of a unit or a course.
 */
enum ActivationAudience: string
{
    case All = 'all';
    case Students = 'students';
    case Staff = 'staff';
}
