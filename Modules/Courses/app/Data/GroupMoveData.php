<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class GroupMoveData extends Data
{
    public function __construct(
        /** The group that the person moves to. */
        public readonly int $groupId,
    ) {}
}
