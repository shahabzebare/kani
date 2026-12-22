<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Spatie\LaravelData\Data;

final class NavSectionData extends Data
{
    /**
     * @param  list<NavItemData>  $items
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly array $items,
    ) {}
}
