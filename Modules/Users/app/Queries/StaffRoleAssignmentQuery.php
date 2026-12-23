<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Data\Reach;
use Modules\Users\Models\StaffRoleAssignment;

/**
 * @extends Builder<StaffRoleAssignment>
 */
final class StaffRoleAssignmentQuery extends Builder
{
    public function heldBy(int $userId): self
    {
        return $this->where('user_id', $userId);
    }

    /**
     * The roles that reach furthest first.
     */
    public function orderByRank(): self
    {
        return $this
            ->orderByRaw("array_position(array['site_admin', 'registrar', 'org_manager', 'org_viewer'], role)")
            ->orderBy('org_unit_id')
            ->orderBy('id');
    }

    /**
     * The roles of people somebody may see.
     */
    public function visibleWithin(Reach $reach): self
    {
        return $reach->everywhere ? $this : $this->whereIn('org_unit_id', $reach->orgUnitIds);
    }
}
