<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;

final readonly class RoleBasedStaffAccess implements StaffAccess
{
    public function __construct(
        private RoleStore $roles,
        private OrgTree $tree,
    ) {}

    public function allows(int $userId, Ability $ability, ?int $orgUnitId = null): bool
    {
        foreach ($this->roles->rolesOf($userId) as ['role' => $role, 'unit' => $unit]) {
            if (! $role->allows($ability)) {
                continue;
            }

            if ($unit === null || ($orgUnitId !== null && $this->tree->isWithin($orgUnitId, $unit))) {
                return true;
            }
        }

        return false;
    }

    public function reach(int $userId, Ability $ability): Reach
    {
        $units = [];

        foreach ($this->roles->rolesOf($userId) as ['role' => $role, 'unit' => $unit]) {
            if (! $role->allows($ability)) {
                continue;
            }

            if ($unit === null) {
                return new Reach(everywhere: true);
            }

            $units[] = $unit;
        }

        return new Reach(false, $units === [] ? [] : $this->tree->withDescendants($units));
    }

    public function hasRole(int $userId, StaffRole $role): bool
    {
        return array_any($this->roles->rolesOf($userId), fn (array $held): bool => $held['role'] === $role);
    }

    public function holdersOf(StaffRole $role): array
    {
        return array_values(array_filter(
            StaffRoleAssignment::query()->where('role', $role)->distinct()->orderBy('user_id')->pluck('user_id')->all(),
            is_int(...),
        ));
    }
}
