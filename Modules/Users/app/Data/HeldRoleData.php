<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\StaffRole;
use Spatie\LaravelData\Data;

final class HeldRoleData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly StaffRole $role,
        /** Null for the whole university. */
        public readonly ?string $unit,
        public readonly ?string $assignedBy,
        public readonly bool $isFromSis,
        /** Null when the reader may not remove it. */
        public readonly ?string $removeUrl,
        public readonly ?string $personName = null,
        public readonly ?string $personUrl = null,
    ) {}
}
