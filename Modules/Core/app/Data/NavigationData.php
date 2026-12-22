<?php

declare(strict_types=1);

namespace Modules\Core\Data;

use Spatie\LaravelData\Data;

final class NavigationData extends Data
{
    /**
     * @param  list<NavItemData>  $primary
     * @param  list<NavSectionData>  $sections
     */
    public function __construct(
        public readonly array $primary = [],
        public readonly array $sections = [],
    ) {}
}
