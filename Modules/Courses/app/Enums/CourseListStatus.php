<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * The status filter of the list of all courses.
 */
enum CourseListStatus: string
{
    case Current = 'current';
    case Hidden = 'hidden';
    case Archived = 'archived';
    case Deleted = 'deleted';
}
