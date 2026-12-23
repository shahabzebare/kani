<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\StaffRole;
use Spatie\LaravelData\Data;

/**
 * What one staff role does for the question on the "Check access" page.
 */
final class AccessReasonData extends Data
{
    public function __construct(
        public readonly StaffRole $role,
        public readonly ?string $unit,
        /** The role includes the ability. */
        public readonly bool $hasAbility,
        /** The role covers the unit that was asked about. */
        public readonly bool $coversUnit,
    ) {}
}
