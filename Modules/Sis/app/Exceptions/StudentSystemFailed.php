<?php

declare(strict_types=1);

namespace Modules\Sis\Exceptions;

use Modules\Sis\Enums\SyncFailure;
use RuntimeException;
use Throwable;

/**
 * The student system didn't give a complete answer. The sync then changes nothing at all.
 */
final class StudentSystemFailed extends RuntimeException
{
    public function __construct(public readonly SyncFailure $reason, ?Throwable $previous = null)
    {
        parent::__construct("The student system sync failed: {$reason->value}.", previous: $previous);
    }
}
