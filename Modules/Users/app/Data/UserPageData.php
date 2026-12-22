<?php

declare(strict_types=1);

namespace Modules\Users\Data;

use Spatie\LaravelData\Data;

final class UserPageData extends Data
{
    /**
     * @param  list<UserSummaryData>  $people
     */
    public function __construct(
        public readonly array $people,
        public readonly int $total,
    ) {}
}
