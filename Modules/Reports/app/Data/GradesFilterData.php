<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Modules\Grades\Enums\TotalKind;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class GradesFilterData extends Data
{
    public function __construct(
        /** One column of the gradebook. Null for the course total. */
        public readonly ?int $column = null,
        public readonly TotalKind $total = TotalKind::SoFar,
        /** Only students with this letter, by its place from the top. */
        public readonly ?int $band = null,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}
}
