<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class ItemPlaceData extends Data
{
    public function __construct(
        public readonly int $sectionId,
        /** 0 is the top. A number past the end is the bottom. */
        #[Min(0)]
        public readonly int $position,
    ) {}
}
