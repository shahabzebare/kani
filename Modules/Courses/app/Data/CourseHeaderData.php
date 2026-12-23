<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class CourseHeaderData extends Data
{
    /**
     * @param  list<CourseTabData>  $tabs
     */
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $title,
        public readonly string $url,
        public readonly bool $isVisible,
        public readonly bool $isArchived,
        public readonly array $tabs,
    ) {}
}
