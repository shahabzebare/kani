<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

/**
 * Lets a module stop an account from being deleted for good because it holds that person's records.
 *
 * Tag the implementation with this interface's name in the module's service provider. A foreign key without
 * "on delete cascade" is still needed as the last line of defence.
 */
interface KeepsAccounts
{
    public function hasRecordsOf(int $userId): bool;
}
