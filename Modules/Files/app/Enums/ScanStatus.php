<?php

declare(strict_types=1);

namespace Modules\Files\Enums;

/**
 * What the virus scanner said about the contents of a file.
 */
enum ScanStatus: string
{
    case Pending = 'pending';
    case Clean = 'clean';
    case Infected = 'infected';
    case Skipped = 'skipped';
}
