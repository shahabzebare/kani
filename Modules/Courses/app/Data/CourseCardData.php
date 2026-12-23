<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Data;

/**
 * A course in a list.
 */
final class CourseCardData extends Data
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
        public readonly ?string $term,
        public readonly string $orgUnit,
        public readonly bool $isVisible,
        public readonly bool $isArchived,
        /** The reader's own role, or null in lists for staff. */
        public readonly ?CourseRole $role,
    ) {}
}
