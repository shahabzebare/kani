<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A notice at the top of the course page.
 */
final class CourseNoticeData extends Data
{
    public function __construct(
        public readonly string $title,
        /** Plain text, short. */
        public readonly string $text,
        public readonly string $url,
        public readonly ?CarbonImmutable $at,
        public readonly bool $isNew,
        public readonly bool $isUrgent,
    ) {}
}
