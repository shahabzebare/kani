<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Modules\Users\Enums\AccountStatus;

final readonly class AccountStatusChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $userId,
        public AccountStatus $from,
        public AccountStatus $to,
        public int $actorId,
        public ?string $reason,
    ) {}
}
