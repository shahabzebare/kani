<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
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
}
