<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\StaffRole;

/**
 * What a person may do because of a staff role. Course roles belong to the Courses module.
 *
 * Any number of questions about one person costs no query when the cache is warm and at most two when it is cold.
 * A change of role applies from the next request. Accounts that are not active are allowed nothing.
 */
interface StaffAccess
{
    /**
     * Without a unit this asks for the whole university. With one, a role on that unit or any unit above it counts.
     */
    public function allows(int $userId, Ability $ability, ?int $orgUnitId = null): bool;

    /**
     * Where the person has the ability. Use it to filter a list in one query.
     */
    public function reach(int $userId, Ability $ability): Reach;

    /**
     * Whether the person holds this role anywhere.
     */
    public function hasRole(int $userId, StaffRole $role): bool;

    /**
     * For telling them something, such as that a service is down.
     *
     * @return list<int> user ids
     */
    public function holdersOf(StaffRole $role): array;
}
