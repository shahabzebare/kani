<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

final class MissingStudentData extends Data
{
    /**
     * @param  list<MissingItemData>  $items  what isn't handed in, the oldest first
     */
    public function __construct(
        public readonly int $userId,
        public readonly array $items,
    ) {}
}
