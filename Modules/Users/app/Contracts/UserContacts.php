<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\UserContactData;

/**
 * How to reach people outside the app. Only for sending them messages, never for showing addresses on a page.
 */
interface UserContacts
{
    /**
     * Accounts that are not active are left out of the result.
     *
     * @param  list<int>  $ids
     * @return array<int, UserContactData> keyed by user id
     */
    public function findMany(array $ids): array;

    /**
     * Records that this person has proven the number is theirs. Several people may share a number, as brothers and
     * sisters do with a family phone.
     */
    public function confirmPhone(int $userId, string $phone): void;

    /**
     * @return list<int> the active accounts that confirmed this number
     */
    public function idsByPhone(string $phone): array;
}
