<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Data;

/**
 * A course as one of its members sees it in a list of their own.
 */
final class OwnCourseData extends Data
{
    /**
     * @param  list<string>  $teachers
     */
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $title,
        public readonly string $url,
        public readonly array $teachers,
        public readonly CourseRole $role,
        public readonly bool $isVisible,
        public readonly ?string $term,
        /** 1 in the week the term starts. Null before and after the term, and without one. */
        public readonly ?int $termWeek,
        /** Whether the term is over. */
        public readonly bool $hasEnded,
    ) {}
}
