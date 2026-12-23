<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\StaffRole;
use Spatie\LaravelData\Data;

final class StaffRoleFormData extends Data
{
    public function __construct(
        public readonly StaffRole $role,
        /** Null for a role that covers the whole university. */
        public readonly ?int $orgUnitId,
    ) {}
}
