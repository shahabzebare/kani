<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class ClassBandData extends Data
{
    public function __construct(
        /** In the reader's language. */
        public readonly string $label,
        /** The percentage it starts at, such as "85" or "49.5". */
        public readonly string $from,
        public readonly bool $isPass,
    ) {}
}
