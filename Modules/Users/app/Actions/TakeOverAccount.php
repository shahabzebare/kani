<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Enums\AccountSource;
use Modules\Users\Events\AccountUpdated;
use Modules\Users\Services\AccountLocker;

/**
 * Lets staff correct an account by hand. The student system no longer changes it afterwards.
 */
final readonly class TakeOverAccount
{
    public function __construct(
        private CurrentUser $me,
        private AccountLocker $accounts,
    ) {}

    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $user = $this->accounts->lock($userId, AccountAction::TakeOver);
            $from = $user->managed_by;
            $user->update(['managed_by' => AccountSource::Manual]);

            event(new AccountUpdated($user->id, $this->me->id(), ['managed_by' => [$from->value, AccountSource::Manual->value]]));
        });
    }
}
