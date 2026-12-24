<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

enum ProblemStatus: string
{
    case Open = 'open';
    case Ignored = 'ignored';
    /** The sync no longer meets the problem. */
    case Resolved = 'resolved';
}
