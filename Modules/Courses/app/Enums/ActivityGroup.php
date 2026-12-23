<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * Where a type is listed when a teacher adds content.
 */
enum ActivityGroup: string
{
    case Resource = 'resource';
    case Activity = 'activity';
}
