<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Modules\Courses\Enums\LinkTarget;
use Spatie\LaravelData\Data;

/**
 * What the course page shows beside the title of an item. Leave out what doesn't apply.
 */
final class ActivityFactsData extends Data
{
    public function __construct(
        /** Such as "PDF". */
        public readonly ?string $fileType = null,
        public readonly ?int $sizeBytes = null,
        /** The site a link goes to. */
        public readonly ?string $host = null,
        /** Set for an item that leads straight to another site. */
        public readonly ?LinkTarget $target = null,
        public readonly ?CarbonImmutable $opensAt = null,
        public readonly ?CarbonImmutable $dueAt = null,
        public readonly ?CarbonImmutable $closesAt = null,
        public readonly ?float $points = null,
    ) {}
}
