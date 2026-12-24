<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * What became of one activation link in a run.
 */
enum LinkState: string
{
    case Waiting = 'waiting';
    case Sent = 'sent';
    case Failed = 'failed';
    /** The account was activated, closed or given another code before its turn came. */
    case Skipped = 'skipped';
}
