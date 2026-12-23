<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum SaveStatus: string
{
    case Saved = 'ok';
    case Duplicate = 'duplicate';
    case Resync = 'resync';
    case Late = 'late';
    case Closed = 'closed';
    case StaleSession = 'stale';
    case Slow = 'slow';
    case WrongNetwork = 'network';
    case Missing = 'missing';
}
