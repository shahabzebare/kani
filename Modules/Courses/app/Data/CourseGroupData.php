<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class CourseGroupData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        /** Whether the reader is in this group. */
        public readonly bool $isOwn = false,
    ) {}
}
