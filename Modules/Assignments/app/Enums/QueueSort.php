<?php

declare(strict_types=1);

namespace Modules\Assignments\Enums;

enum QueueSort: string
{
    case Name = 'name';
    case Submitted = 'submitted';
}
