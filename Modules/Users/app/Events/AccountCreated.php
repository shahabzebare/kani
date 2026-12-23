<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * The actor is null when the installation created the account.
 */
final readonly class AccountCreated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $userId,
        public ?int $actorId,
    ) {}
}
