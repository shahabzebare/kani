<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * A question with answers that a person marks.
 */
final class GradingSlotData extends Data
{
    public function __construct(
        public readonly int $slotId,
        public readonly int $number,
        public readonly string $name,
        public readonly int $waiting,
        public readonly int $total,
    ) {}
}
