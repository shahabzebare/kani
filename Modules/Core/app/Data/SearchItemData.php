<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Spatie\LaravelData\Data;

/**
 * One result in the search box.
 */
final class SearchItemData extends Data
{
    public function __construct(
        /** Unique among all results, such as "course-12". */
        public readonly string $key,
        public readonly string $label,
        public readonly string $icon,
        public readonly string $href,
        /** What tells two results with the same name apart, such as the term or the department. */
        public readonly ?string $detail = null,
        /** A code or number, written left to right in every language. */
        public readonly ?string $hint = null,
    ) {}
}
