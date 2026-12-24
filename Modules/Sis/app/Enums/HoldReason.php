<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

/**
 * Why removals wait for a person. The text is sis.hold.{value}.
 */
enum HoldReason: string
{
    case ManyAccounts = 'many_accounts';
    case ManyMembers = 'many_members';
    case CourseEmptied = 'course_emptied';
}
