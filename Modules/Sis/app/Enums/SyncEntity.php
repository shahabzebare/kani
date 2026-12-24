<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

enum SyncEntity: string
{
    case OrgUnit = 'org_unit';
    case Term = 'term';
    case User = 'user';
    case Course = 'course';
    case Membership = 'membership';
}
