<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\KeepsAccounts;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Events\AccountDeleted;
use Modules\Users\Services\AccountLocker;
use Modules\Users\Services\RoleStore;
use Modules\Users\Services\SessionRegistry;

/**
 * For accounts made by mistake. An account with grades or work is archived instead.
 */
final readonly class DeleteAccount
{
    /**
     * @param  iterable<KeepsAccounts>  $keepers
     */
    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
        private SessionRegistry $sessions,
        private RoleStore $roles,
        #[Tag(KeepsAccounts::class)] private iterable $keepers,
    ) {}

    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $user = $this->accounts->lock($userId, AccountAction::Delete);

            foreach ($this->keepers as $keeper) {
                throw_if($keeper->hasRecordsOf($user->id), ValidationException::withMessages(['account' => __('users.has_records')]));
            }

            $this->sessions->endAll($user->id);
            $user->delete();
            $this->roles->forget($user->id);

            event(new AccountDeleted($user->id, $this->me->id()));
        });
    }
}
