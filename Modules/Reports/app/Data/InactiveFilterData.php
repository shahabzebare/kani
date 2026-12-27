<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Modules\Reports\Enums\QuietDays;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class InactiveFilterData extends Data
{
    public function __construct(
        public readonly QuietDays $days = QuietDays::TwoWeeks,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
