<?php

declare(strict_types=1);

namespace Modules\Grades\Enums;

/**
 * Who a total is for. Students only ever get totals of what they may see.
 */
enum Audience: string
{
    case Staff = 'staff';
    case Student = 'student';
}
