<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * A category to choose in the form of an activity, in the order of the gradebook.
 */
final class CategoryOptionData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        /** 0 for the course itself, 1 for a category and 2 for one inside another. */
        public readonly int $depth,
    ) {}
}
