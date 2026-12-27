<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Modules\Users\Data\AccountPlan;
use Modules\Users\Models\User;

/**
 * A plan together with what is needed to carry it out.
 */
final readonly class AccountDraft
{
    /**
     * @param  User|null  $user  null for a new account and when the row can't be used
     * @param  array<string, string|int>  $columns  what to write
     */
    public function __construct(
        public AccountPlan $plan,
        public ?User $user = null,
        public array $columns = [],
    ) {}
}
