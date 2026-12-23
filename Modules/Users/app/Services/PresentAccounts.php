<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Data\AccountRowData;
use Modules\Users\Data\HeldRoleData;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

/**
 * Accounts and roles as the administration pages show them.
 */
final readonly class PresentAccounts
{
    public function __construct(
        private FormatUserName $formatName,
        private OrgUnitNames $unitNames,
        private StaffRoleRules $roleRules,
    ) {}

    public function row(User $user): AccountRowData
    {
        return new AccountRowData(
            url: route('admin.users.show', $user->id),
            name: $this->formatName->full($user),
            initials: $this->formatName->initials($user),
            username: $user->username,
            number: $user->student_number ?? $user->staff_number,
            email: $user->email,
            unit: $this->unitNames->of($user->home_org_unit_id),
            roles: array_values(array_unique($user->staffRoles->map(fn (StaffRoleAssignment $held): StaffRole => $held->role)->all(), SORT_REGULAR)),
            status: $user->status,
            source: $user->managed_by,
            lastSeenAt: $user->last_seen_at?->toIso8601String(),
        );
    }

    /**
     * Load "assigner" before, and "user" to name the person as well.
     */
    public function role(StaffRoleAssignment $held, bool $withPerson = false): HeldRoleData
    {
        $isFromSis = $held->source === 'sis';
        $canRemove = ! $isFromSis && $this->roleRules->allows($held->role, $held->org_unit_id);

        return new HeldRoleData(
            id: $held->id,
            role: $held->role,
            unit: $this->unitNames->of($held->org_unit_id),
            assignedBy: $held->assigner === null ? null : $this->formatName->full($held->assigner),
            isFromSis: $isFromSis,
            removeUrl: $canRemove ? route('admin.roles.destroy', $held->id) : null,
            personName: $withPerson ? $this->formatName->full($held->user) : null,
            personUrl: $withPerson ? route('admin.users.show', $held->user_id) : null,
        );
    }
}
