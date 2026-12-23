<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\StaffRole;

/**
 * Who may give and take which role. A unit's manager only does so for the units below their own, so nobody can put
 * somebody beside or above themselves.
 */
final readonly class StaffRoleRules
{
    public function __construct(
        private CurrentUser $me,
        private OrgTree $tree,
    ) {}

    public function allows(StaffRole $role, ?int $orgUnitId): bool
    {
        if ($role->isSiteWide()) {
            return $orgUnitId === null && $this->me->can(Ability::ManageSiteRoles);
        }

        $unit = $this->tree->units()[$orgUnitId ?? 0] ?? null;

        return $unit !== null && $this->me->can(Ability::AssignStaffRoles, $unit['parent']);
    }

    public function authorize(StaffRole $role, ?int $orgUnitId): void
    {
        throw_unless($this->allows($role, $orgUnitId), AuthorizationException::class);
    }

    /**
     * The roles the signed-in person can give somewhere.
     *
     * @return list<StaffRole>
     */
    public function assignableRoles(): array
    {
        $units = $this->assignableUnits();

        return array_values(array_filter(
            StaffRole::cases(),
            fn (StaffRole $role): bool => $role->isSiteWide() ? $this->allows($role, null) : $units !== [],
        ));
    }

    /**
     * The units where the signed-in person can give a role.
     *
     * @return list<int>
     */
    public function assignableUnits(): array
    {
        return array_values(array_filter(
            array_keys($this->tree->units()),
            fn (int $id): bool => $this->tree->units()[$id]['active'] && $this->allows(StaffRole::OrgViewer, $id),
        ));
    }
}
