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
    /** Mail and push for whole classes. Apart, so that they can't hold up a password email or an urgent message. */
    case Deliveries = 'deliveries';
    /** One worker, because messages have to go out slowly. */
    case WhatsApp = 'whatsapp';
    case Default = 'default';
    case Imports = 'imports';
    /** The student system sync, on the "long" connection. */
    case Sis = 'sis';
}
