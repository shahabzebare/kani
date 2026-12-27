<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Carbon\CarbonImmutable;
use Modules\Quizzes\Enums\GradeMethod;
use Modules\Quizzes\Enums\Navigation;
use Modules\Quizzes\Enums\ReviewPreset;
use Spatie\LaravelData\Data;

/**
 * What everyone in the course may know about a quiz before they start. A student sees their own times.
 */
final class QuizFactsData extends Data
{
    public function __construct(
        public readonly ?CarbonImmutable $opensAt,
        public readonly ?CarbonImmutable $closesAt,
        /** In minutes. */
        public readonly ?int $timeLimit,
        /** The times are those of a student with an extension. */
        public readonly bool $isExtended,
        public readonly ?int $attemptsAllowed,
        public readonly GradeMethod $gradeMethod,
        public readonly Navigation $navigation,
        public readonly ReviewPreset $review,
        public readonly int $questions,
        public readonly ?float $maxPoints,
        public readonly ?float $passPoints,
        public readonly bool $hasPassword,
        public readonly bool $hasNetworks,
    ) {}
}
