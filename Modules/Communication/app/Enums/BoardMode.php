<?php

declare(strict_types=1);

namespace Modules\Communication\Enums;

/**
 * Who may start a topic. Everyone in the course may reply.
 */
enum BoardMode: string
{
    case Open = 'open';
    case StaffThreads = 'staff_threads';
}
