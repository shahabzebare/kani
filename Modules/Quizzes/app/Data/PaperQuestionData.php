<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Questions\Data\StudentQuestionData;
use Spatie\LaravelData\Data;

/**
 * A question at its place in one student's attempt.
 */
final class PaperQuestionData extends Data
{
    public function __construct(
        public readonly int $position,
        public readonly int $page,
        public readonly float $maxMark,
        /** With the choices in this student's order. */
        public readonly StudentQuestionData $question,
    ) {}
}
