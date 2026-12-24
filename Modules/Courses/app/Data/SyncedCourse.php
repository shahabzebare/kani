<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

/**
 * A course as it is taught in one term, as the student system knows it.
 */
final readonly class SyncedCourse
{
    /**
     * @param  string  $code  belongs to this course in this term only, never to next year's
     * @param  string  $unitCode  the department's code in the student system
     * @param  string|null  $altTitle  the title in another language
     */
    public function __construct(
        public string $code,
        public string $termCode,
        public string $unitCode,
        public string $title,
        public ?string $altTitle = null,
    ) {}
}
