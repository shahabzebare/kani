<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

enum SyncTrigger: string
{
    case Schedule = 'schedule';
    case Manual = 'manual';
}
