<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Too many wrong passwords.
 */
final readonly class AccountLocked implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $userId,
        public CarbonImmutable $until,
    ) {}
}
