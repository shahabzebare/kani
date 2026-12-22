<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\UserSummaryData;

/**
 * How other modules read users. Takes a list of ids so that a page of people costs one query.
 */
interface UserDirectory
{
    /**
     * Unknown ids are left out of the result.
     *
     * @param  list<int>  $ids
     * @return array<int, UserSummaryData> keyed by user id
     */
    public function findMany(array $ids): array;
}
