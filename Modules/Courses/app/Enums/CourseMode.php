<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * How someone who may edit a course looks at its page.
 */
enum CourseMode: string
{
    case View = 'view';
    case Edit = 'edit';
    /** The page as a student sees it. */
    case Student = 'student';
}
