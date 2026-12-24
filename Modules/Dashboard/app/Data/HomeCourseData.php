<?php

declare(strict_types=1);

namespace Modules\Dashboard\Data;

use Spatie\LaravelData\Data;

/**
 * A course on the home page.
 */
final class HomeCourseData extends Data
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
        public readonly bool $isVisible,
        /** What the student has to do next. */
        public readonly ?AgendaRowData $next,
    ) {}
}
