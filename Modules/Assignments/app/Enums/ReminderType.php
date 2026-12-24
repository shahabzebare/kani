<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

enum ReminderType: string
{
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';
}
