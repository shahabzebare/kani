<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum CloseStatus: string
{
    /** Submitted before. */
    case Done = 'done';
    /** The deadline moved, so there is nothing to do yet. */
    case Early = 'early';
    case Missing = 'missing';
    case StaleSession = 'stale';
}
