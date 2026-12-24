<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Queries\UserQuery;

/**
 * The people an activation is about, found by ActivationTargets.
 */
final readonly class ActivationTargetData
{
    public function __construct(
        /** Null for the whole university. */
        public ?int $unitId,
        /** Null unless it is a group of another module. */
        public ?string $groupName,
        /** Accounts that wait to be activated, whether or not they have a code. */
        public UserQuery $people,
    ) {}
}
