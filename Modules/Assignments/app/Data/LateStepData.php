<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

final class LateStepData extends Data
{
    public function __construct(
        /** Up to and including this many minutes late. Null for everything later than the other steps. */
        public readonly ?int $upToMinutes,
        /** What is lost, as a part of the assignment's maximum. */
        public readonly float $percent,
    ) {}
}
