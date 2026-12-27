<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A report as a file: what it is about, and its table.
 */
final class ReportFileData extends Data
{
    /**
     * @param  list<string>  $headings
     * @param  list<list<string|int|float|CarbonImmutable|null>>  $rows
     */
    public function __construct(
        /** Only Latin letters, such as "not-handed-in-CS-301". The date is added. */
        public readonly string $name,
        public readonly string $title,
        /** The course or unit, and what was chosen on the screen. */
        public readonly string $about,
        /** What counts and what doesn't, in the words of the screen. */
        public readonly string $meaning,
        public readonly array $headings,
        public readonly array $rows,
    ) {}
}
