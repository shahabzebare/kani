<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Data;

final class TypedMarkData extends Data
{
    public function __construct(
        public readonly int $userId,
        /** As the teacher typed it. Empty clears the mark. */
        public readonly ?string $points,
        /** The version of the mark that the teacher saw, or 0 when there was none. */
        public readonly int $version,
    ) {}
}
