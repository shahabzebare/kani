<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Enums\Ability;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

/**
 * Nobody manages people above them: site admins and registrars are managed by site admins, people with a role on a unit
 * by those two, and everybody else also by the manager of their unit.
 */
final readonly class AccountRank
{
    public function __construct(private StaffAccess $access) {}

    public function isBelow(User $target, int $staffId): bool
    {
        if ($this->access->allows($staffId, Ability::ManageSiteRoles)) {
            return true;
        }

        // Somebody with access to the whole university may manage people with a role on one unit.
        return $target->staffRoles->every(
            fn (StaffRoleAssignment $held): bool => ! $held->role->isSiteWide() && $this->access->allows($staffId, Ability::ManageUsers),
        );
    }
}
