<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Enums\AccountAction;
use Modules\Users\Models\User;

/**
 * Reads an account for a change by staff: locks the row, so two changes take turns, then checks the rules against what
 * is really there. Call it inside a transaction.
 */
final readonly class AccountLocker
{
    public function __construct(private AccountRules $rules) {}

    public function lock(int $userId, AccountAction $action): User
    {
        $user = User::query()->with('staffRoles')->lockForUpdate()->findOrFail($userId);
        $this->rules->authorize($user, $action);

        return $user;
    }
}
