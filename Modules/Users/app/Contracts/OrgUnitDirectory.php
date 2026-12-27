<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;

/**
 * How other modules read organisation units. The whole tree is cached, so calls are cheap.
 */
interface OrgUnitDirectory
{
    /**
     * Unknown ids are left out of the result.
     *
     * @param  list<int>  $ids
     * @return array<int, OrgUnitSummaryData> keyed by unit id
     */
    public function findMany(array $ids): array;

    /**
     * The active units inside a reach, each parent before its children, for a select.
     *
     * @return list<OrgUnitSummaryData>
     */
    public function options(Reach $reach): array;

    /**
     * A unit and everything under it. Use it for a "this college and its departments" filter.
     *
     * @return list<int>
     */
    public function withDescendants(int $id): array;

    /**
     * Units that are hidden, or under a hidden one. Only staff see what belongs to them.
     *
     * @return list<int>
     */
    public function hidden(): array;
}
