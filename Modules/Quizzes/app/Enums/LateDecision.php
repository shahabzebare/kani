<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum LateDecision: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
