<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum ReviewPhase: string
{
    case During = 'during';
    case ImmediatelyAfter = 'immediately_after';
    case LaterWhileOpen = 'later_while_open';
    case AfterClose = 'after_close';
}
