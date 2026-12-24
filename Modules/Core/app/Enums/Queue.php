<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * The named queues. Exam work has its own workers, so nothing else can delay it.
 */
enum Queue: string
{
    case Exam = 'exam';
    case Audit = 'audit';
    case Grades = 'grades';
    case Notifications = 'notifications';
    case Default = 'default';
    case Imports = 'imports';
    /** The student system sync, on the "long" connection. */
    case Sis = 'sis';
}
