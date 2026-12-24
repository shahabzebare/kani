<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * The structure of a gradebook, for every page about it.
 */
final class GradebookData extends Data
{
    /**
     * @param  list<PartData>  $parts  every category before what is inside it
     */
    public function __construct(
        public readonly string $maxPoints,
        public readonly ?string $passPercent,
        public readonly int $displayDecimals,
        public readonly bool $allowOverMax,
        /** The totals are being calculated again. */
        public readonly bool $isUpdating,
        public readonly bool $hasFailed,
        public readonly ?CarbonImmutable $updatedAt,
        public readonly array $parts,
    ) {}
}
