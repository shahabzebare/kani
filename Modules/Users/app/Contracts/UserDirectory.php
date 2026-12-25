<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\UserPageData;
use Modules\Users\Data\UserSummaryData;

/**
 * How other modules read users. Takes a list of ids so that a page of people costs one query.
 *
 * The caller decides who may see student numbers, usernames and other identity fields.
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

    /**
     * One page of these people in name order, for a participant list. Search matches names in either script, numbers,
     * the username, email and phone.
     *
     * Set $namesOnly for a reader who may not see those. A match would tell them whose number or address it is.
     *
     * @param  list<int>  $ids
     */
    public function page(array $ids, string $search = '', int $page = 1, int $perPage = 25, bool $namesOnly = false): UserPageData;

    /**
     * Active accounts anywhere in the university, for picking a person. Empty text finds nobody.
     *
     * @return list<UserSummaryData>
     */
    public function search(string $text, int $limit = 20): array;

    /**
     * The best matches among these people, whatever the state of their accounts. Empty text finds nobody.
     *
     * @param  list<int>  $ids
     * @return list<UserSummaryData>
     */
    public function searchAmong(array $ids, string $text, int $limit = 20): array;
}
