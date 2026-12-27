<?php

declare(strict_types=1);

namespace Modules\Reports\Data;

use Spatie\LaravelData\Data;

final class InactiveStudentData extends Data
{
    public function __construct(
        public readonly int $userId,
        public readonly ?int $homeUnitId,
        /** Null for a student who never did anything in these courses. */
        public readonly ?string $lastActiveAt,
        public readonly int $courses,
    ) {}
}
