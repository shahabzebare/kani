<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Modules\Users\Enums\OrgUnitType;
use Spatie\LaravelData\Data;

/**
 * An organisation unit as other modules see it, named in the reader's language.
 */
final class OrgUnitSummaryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly OrgUnitType $type,
        public readonly string $code,
        public readonly string $name,
        /** 0 for the university itself. */
        public readonly int $depth,
        public readonly bool $isActive,
        /** False when this unit or any unit above it is hidden. */
        public readonly bool $isVisible,
    ) {}
}
