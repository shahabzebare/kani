<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Modules\Grades\Enums\Aggregation;
use Spatie\LaravelData\Data;

/**
 * What only a category has.
 */
final class CategoryFactsData extends Data
{
    public function __construct(
        public readonly Aggregation $aggregation,
        public readonly int $dropLowest,
        /** False when the columns are too different to leave the lowest one out. */
        public readonly bool $dropsLowest,
        /** What the weights, or the points, inside it add up to. */
        public readonly string $sum,
    ) {}
}
