<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

enum AttentionTone: string
{
    /** Something waits for a decision. */
    case Info = 'info';
    /** Something works less well than it should. */
    case Warning = 'warning';
    /** Something doesn't work. */
    case Danger = 'danger';
}
