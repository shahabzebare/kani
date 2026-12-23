<?php

declare(strict_types=1);

namespace Modules\Users\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Users\Enums\AccountAction;
use Modules\Users\Services\AccountLocker;

final readonly class UnlockAccount
{
    public function __construct(private AccountLocker $accounts) {}

    public function handle(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $this->accounts->lock($userId, AccountAction::Unlock)->update(['locked_until' => null]);
        });
    }
}
