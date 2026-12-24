<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

enum VersionStatus: string
{
    /** Never given to students. */
    case Draft = 'draft';
    case Ready = 'ready';
    /** Retired. Attempts that used it still show it. */
    case Hidden = 'hidden';
}
