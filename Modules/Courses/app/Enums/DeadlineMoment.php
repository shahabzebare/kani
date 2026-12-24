<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * What happens at the time a deadline names.
 */
enum DeadlineMoment: string
{
    case Due = 'due';
    case Opens = 'opens';
    case Closes = 'closes';
}
