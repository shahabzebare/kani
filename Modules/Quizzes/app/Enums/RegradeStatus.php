<?php

declare(strict_types=1);

namespace Modules\Quizzes\Enums;

enum RegradeStatus: string
{
    case Checking = 'checking';
    /** The numbers are there. No mark has changed. */
    case Ready = 'ready';
    /** A teacher has confirmed the numbers. */
    case Applying = 'applying';
    case Applied = 'applied';
    case Cancelled = 'cancelled';
    /** Nothing was changed. */
    case Failed = 'failed';
}
