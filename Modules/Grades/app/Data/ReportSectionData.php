<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class ReportSectionData extends Data
{
    /**
     * @param  list<ReportItemData>  $items
     */
    public function __construct(
        public readonly int $id,
        /** Null for the columns that are in no category. */
        public readonly ?string $title,
        /** 1 for a category of the course, 2 for one inside it. */
        public readonly int $depth,
        /** Per cent of the course total. Null for columns in no category. */
        public readonly ?string $share,
        public readonly ?string $percent,
        public readonly array $items,
    ) {}
}
