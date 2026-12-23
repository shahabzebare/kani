<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class AccountUpdated implements ShouldDispatchAfterCommit
{
    /**
     * @param  array<string, array{mixed, mixed}>  $changes  the old and new value of each changed column
     */
    public function __construct(
        public int $userId,
        public int $actorId,
        public array $changes,
    ) {}
}
