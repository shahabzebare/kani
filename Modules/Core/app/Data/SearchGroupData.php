<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Spatie\LaravelData\Data;

final class SearchGroupData extends Data
{
    /**
     * @param  list<SearchItemData>  $items
     */
    public function __construct(
        public readonly string $key,
        /** Translated. */
        public readonly string $label,
        public readonly array $items,
    ) {}
}
