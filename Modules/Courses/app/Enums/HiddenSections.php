<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

/**
 * What students see of a section that is hidden.
 */
enum HiddenSections: string
{
    /** Its title with the words "Not available". */
    case Collapsed = 'collapsed';
    case Invisible = 'invisible';
}
