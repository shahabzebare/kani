<?php

declare(strict_types=1);

namespace Modules\Sis\Enums;

enum SyncStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    /** Some records could not be saved. All others were. */
    case Partial = 'partial';
    case Failed = 'failed';
    /** Everything is done but the removals, which wait for a person. */
    case HeldForApproval = 'held_for_approval';
    case SucceededWithoutRemovals = 'succeeded_without_removals';
}
