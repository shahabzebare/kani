<?php

declare(strict_types=1);

namespace Modules\Communication\Enums;

/**
 * Who an announcement is for, in its course, unit or university.
 */
enum Audience: string
{
    case Everyone = 'everyone';
    case Students = 'students';
    /** Everyone in a course who isn't a student, and people with a staff role. */
    case Staff = 'staff';
    /** The people in one group of a course. */
    case Group = 'group';
}
