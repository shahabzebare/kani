<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * How a question with several right choices is marked.
 */
enum Scoring: string
{
    /** Every right choice earns its share, and wrong ones can take some away. */
    case Partial = 'partial';
    case AllOrNothing = 'all_or_nothing';
}
