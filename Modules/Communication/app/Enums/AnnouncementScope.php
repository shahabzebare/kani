<?php

declare(strict_types=1);

namespace Modules\Communication\Enums;

/**
 * How far an announcement goes.
 */
enum AnnouncementScope: string
{
    case Course = 'course';
    /** A unit and everything under it. */
    case OrgUnit = 'org_unit';
    case Site = 'site';
}
