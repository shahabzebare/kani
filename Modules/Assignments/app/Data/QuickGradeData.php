<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

/**
 * One changed box in the grading table.
 */
final class QuickGradeData extends Data
{
    public function __construct(
        public readonly int $studentId,
        public readonly int $version,
        public readonly ?string $points,
    ) {}
}
