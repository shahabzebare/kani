<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class HistoryFilterData extends Data
{
    public function __construct(
        public readonly ?int $student = null,
        public readonly ?int $column = null,
        /** Only marks that replaced or removed another one. */
        public readonly bool $revised = false,
    ) {}
}
