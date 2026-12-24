<?php

declare(strict_types=1);

namespace Modules\Notifications\Enums;

enum Priority: string
{
    /** Ignores quiet hours, pauses, muted courses and the daily summary. For changed exam times and the like. */
    case Critical = 'critical';
    case Normal = 'normal';
    case Low = 'low';
}
