<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Modules\Users\Enums\StaffRole;

final readonly class StaffRoleAssigned implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $userId,
        public StaffRole $role,
        public ?int $orgUnitId,
        public int $actorId,
    ) {}
}
