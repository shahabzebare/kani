<?php

declare(strict_types=1);

namespace Modules\Dashboard\Data;

use Spatie\LaravelData\Data;

/**
 * An activity on the "To grade" list.
 */
final class ToGradeData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $courseCode,
        public readonly string $title,
        public readonly string $url,
        public readonly int $count,
        public readonly string $since,
    ) {}
}
