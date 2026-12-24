<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

/**
 * One student in the gradebook. Percentages have two decimals.
 */
final class GradebookRowData extends Data
{
    /**
     * @param  array<int, CellData>  $cells  keyed by column id, without empty ones
     * @param  array<int, string|null>  $categories  the running percentage of each category
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $initials,
        public readonly ?string $studentNumber,
        public readonly array $cells,
        public readonly array $categories,
        /** Without what is still empty. */
        public readonly ?string $running,
        /** Rounded by the rules of the university, with empty columns as 0. */
        public readonly ?string $official,
        public readonly ?string $letter,
        public readonly ?bool $isPass,
    ) {}
}
