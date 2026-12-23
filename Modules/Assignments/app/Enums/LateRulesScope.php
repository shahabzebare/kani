<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

/**
 * Where late rules are set. The nearest one to an assignment applies.
 */
enum LateRulesScope: string
{
    case University = 'university';
    case Unit = 'unit';
    case Course = 'course';
    case Assignment = 'assignment';
}
