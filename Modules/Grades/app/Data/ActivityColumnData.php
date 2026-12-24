<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * What an activity decides about its column in the gradebook. Points are decimals such as "7.5", never floats.
 */
final class ActivityColumnData extends Data
{
    public function __construct(
        /** More than 0 and at most 1000, with up to 3 decimals. */
        public readonly string $maxPoints,
        /** Between 0 and the maximum. */
        public readonly ?string $passPoints = null,
        /** Null puts a new column in the course's top category and leaves an existing one where it is. */
        public readonly ?int $categoryId = null,
    ) {}
}
