<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

enum OrgUnitStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
