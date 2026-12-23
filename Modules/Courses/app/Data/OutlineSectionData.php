<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

/**
 * One section of the course page.
 */
final class OutlineSectionData extends Data
{
    /**
     * @param  list<OutlineItemData>  $items
     */
    public function __construct(
        public readonly int $id,
        /** 0 is the general section. It also numbers sections without a title. */
        public readonly int $number,
        public readonly ?string $title,
        public readonly ?string $summary,
        public readonly bool $isVisible,
        public readonly array $items,
    ) {}
}
