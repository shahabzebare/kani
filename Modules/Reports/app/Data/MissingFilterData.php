<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class MissingFilterData extends Data
{
    public function __construct(
        /** One assignment or quiz. Null for everything whose date has passed. */
        public readonly ?int $item = null,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
