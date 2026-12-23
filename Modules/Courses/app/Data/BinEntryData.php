<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * One thing in a course's recycle bin. A section stands for everything that was in it.
 */
final class BinEntryData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly bool $isSection,
        /** Null for a section without a title. */
        public readonly ?string $title,
        public readonly string $icon,
        /** For a section, how many items come back with it. */
        public readonly int $itemCount,
        public readonly CarbonImmutable $deletedAt,
        public readonly CarbonImmutable $goneAt,
    ) {}
}
