<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Events\AccountStatusChanged;
use Modules\Users\Models\User;
use Modules\Users\Services\AccountLocker;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\SessionRegistry;

/**
 * Suspends, archives or restores an account. A closed account is signed out everywhere at once.
 */
final readonly class ChangeAccountStatus
{
    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
        private SessionRegistry $sessions,
        private RoleStore $roles,
    ) {}

    /**
     * @param  AccountAction::Suspend|AccountAction::Archive|AccountAction::Restore  $action
     */
    public function handle(int $userId, AccountAction $action, ?string $reason = null): void
    {
        DB::transaction(function () use ($userId, $action, $reason): void {
            $user = $this->accounts->lock($userId, $action);
            $from = $user->status;
            $to = $this->statusAfter($user, $action);

            $user->update([
                'status' => $to,
                'status_reason' => $reason,
                'status_changed_at' => now(),
                'status_changed_by' => $this->me->id(),
            ]);

            if ($action !== AccountAction::Restore) {
                $this->sessions->endAll($user->id);
            }

            $this->roles->forget($user->id);

            event(new AccountStatusChanged($user->id, $from, $to, $this->me->id(), $reason));
        });
    }

    /**
     * @param  AccountAction::Suspend|AccountAction::Archive|AccountAction::Restore  $action
     */
    private function statusAfter(User $user, AccountAction $action): AccountStatus
    {
        return match ($action) {
            AccountAction::Suspend => AccountStatus::Suspended,
            AccountAction::Archive => AccountStatus::Archived,
            // Without a password the person still has to activate the account.
            AccountAction::Restore => $user->password === null ? AccountStatus::Pending : AccountStatus::Active,
        };
    }
}
