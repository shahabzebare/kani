<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

/**
 * What the signed-in person may do to an account.
 */
final readonly class AccountRules
{
    public function __construct(
        private CurrentUser $me,
        private AccountRank $rank,
    ) {}

    public function authorizeView(User $target): void
    {
        $this->me->authorize(Ability::ViewUsers, $target->home_org_unit_id);
    }

    public function authorize(User $target, AccountAction $action): void
    {
        throw_unless($this->allows($target, $action), AuthorizationException::class);
    }

    /**
     * @return list<AccountAction>
     */
    public function allowed(User $target): array
    {
        return array_values(array_filter(AccountAction::cases(), fn (AccountAction $action): bool => $this->allows($target, $action)));
    }

    public function allows(User $target, AccountAction $action): bool
    {
        return $this->fits($target, $action)
            && $this->rank->isBelow($target, $this->me->id())
            && (! $this->shutsOut($action) || ! $this->isProtected($target))
            && $this->me->can($this->ability($action), $target->home_org_unit_id);
    }

    /**
     * Whether the action makes sense for the account as it is now.
     */
    private function fits(User $target, AccountAction $action): bool
    {
        $isOpen = in_array($target->status, [AccountStatus::Active, AccountStatus::Pending], true);
        $isAnonymous = $target->anonymised_at !== null;

        return match ($action) {
            AccountAction::Edit => ! $isAnonymous,
            AccountAction::TakeOver => $target->managed_by === AccountSource::Sis && ! $isAnonymous,
            AccountAction::ResetPassword, AccountAction::Suspend => $isOpen,
            AccountAction::Unlock => $target->locked_until?->isFuture() === true,
            AccountAction::Restore => ! $isOpen && ! $isAnonymous,
            AccountAction::Archive => $target->status !== AccountStatus::Archived,
            AccountAction::Anonymise => $target->status === AccountStatus::Archived && ! $isAnonymous,
            AccountAction::Delete => $target->last_login_at === null || $isAnonymous,
        };
    }

    private function ability(AccountAction $action): Ability
    {
        return match ($action) {
            AccountAction::Edit => Ability::ManageUsers,
            AccountAction::ResetPassword, AccountAction::Unlock => Ability::ResetPasswords,
            AccountAction::Suspend, AccountAction::Restore, AccountAction::Archive, AccountAction::TakeOver => Ability::ArchiveUsers,
            AccountAction::Anonymise, AccountAction::Delete => Ability::EraseUsers,
        };
    }

    private function shutsOut(AccountAction $action): bool
    {
        return in_array($action, [AccountAction::Suspend, AccountAction::Archive, AccountAction::Anonymise, AccountAction::Delete], true);
    }

    /**
     * Nobody can shut themselves out, and a site admin's role has to be removed first. That always leaves one admin.
     */
    private function isProtected(User $target): bool
    {
        return $target->id === $this->me->id()
            || $target->staffRoles->contains(fn (StaffRoleAssignment $held): bool => $held->role === StaffRole::SiteAdmin);
    }
}
