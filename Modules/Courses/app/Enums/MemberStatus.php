<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Removed = 'removed';
}
