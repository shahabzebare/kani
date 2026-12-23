<?php

declare(strict_types=1);

namespace Modules\Courses\Enums;

enum LinkTarget: string
{
    case NewTab = 'new_tab';
    case SameTab = 'same_tab';
}
