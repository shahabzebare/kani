<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

/**
 * An item that a person may open, and what they may do in its course.
 */
final class ItemAccessData extends Data
{
    public function __construct(
        public readonly ContentItemData $item,
        public readonly CourseAccessData $course,
    ) {}
}
