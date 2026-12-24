<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * A quiz in numbers. Marks are in points of the gradebook, one for each attempt that has one.
 */
final class QuizSummaryData extends Data
{
    public function __construct(
        public readonly int $running,
        public readonly int $finished,
        public readonly int $toGrade,
        public readonly int $late,
        public readonly ?float $average,
        public readonly ?float $median,
        public readonly ?float $highest,
        public readonly ?float $lowest,
    ) {}
}
