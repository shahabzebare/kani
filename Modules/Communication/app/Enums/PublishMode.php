<?php

declare(strict_types=1);

namespace Modules\Communication\Enums;

/**
 * What the form of an announcement asks for.
 */
enum PublishMode: string
{
    case Draft = 'draft';
    case Now = 'now';
    case Later = 'later';
}
