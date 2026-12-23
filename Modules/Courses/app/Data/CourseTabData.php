<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class CourseTabData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $url,
        /** Tabs are shown from low to high. Course is 10, Participants 20 and Settings 90. */
        public readonly int $order,
    ) {}
}
