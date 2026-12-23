<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * The actor is another person when staff set a temporary password.
 */
final readonly class PasswordChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $userId,
        public int $actorId,
    ) {}
}
