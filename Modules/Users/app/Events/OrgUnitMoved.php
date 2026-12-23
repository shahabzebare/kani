<?php

declare(strict_types=1);

namespace Modules\Users\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class OrgUnitMoved implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $orgUnitId,
        public int $actorId,
    ) {}
}
