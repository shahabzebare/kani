<?php

declare(strict_types=1);

namespace Modules\Reports\Enums;

/**
 * How far a student is with work that isn't handed in.
 */
enum MissingState: string
{
    case Nothing = 'nothing';
    /** Saved and not handed in. */
    case Draft = 'draft';
    /** The teacher gave it back to be done again. */
    case Returned = 'returned';
    /** A quiz attempt is running. */
    case Started = 'started';
}
