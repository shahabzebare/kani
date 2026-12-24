<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Carbon\CarbonImmutable;
use Modules\Grades\Enums\PartType;
use Modules\Grades\Enums\ReleaseState;
use Spatie\LaravelData\Data;

/**
 * A column or category of a gradebook. Exactly one of $item and $category is set.
 */
final class PartData extends Data
{
    public function __construct(
        public readonly PartType $type,
        public readonly int $id,
        /** The category around it. Null for the top one. */
        public readonly ?int $parentId,
        /** 0 for the top category. */
        public readonly int $depth,
        public readonly string $title,
        public readonly ?string $weight,
        /** Per cent of the course total when everything counts. */
        public readonly string $share,
        public readonly ReleaseState $releaseState,
        public readonly ?CarbonImmutable $releaseAt,
        /** Whether students see it, so the categories around it are released too. */
        public readonly bool $isShown,
        public readonly ?ItemFactsData $item = null,
        public readonly ?CategoryFactsData $category = null,
    ) {}
}
