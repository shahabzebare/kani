<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class AccountAnonymised implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $userId,
        public int $actorId,
    ) {}
}
