<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Quizzes\Enums\MarksShown;
use Spatie\LaravelData\Data;

/**
 * What a person may see of an attempt right now.
 */
final class ReviewOptionsData extends Data
{
    public function __construct(
        public readonly bool $attempt = false,
        /** Right or wrong for each question. */
        public readonly bool $correctness = false,
        public readonly MarksShown $marks = MarksShown::Hidden,
        public readonly bool $feedback = false,
        public readonly bool $rightAnswer = false,
    ) {}

    public static function everything(): self
    {
        return new self(true, true, MarksShown::Shown, true, true);
    }

    /**
     * For a mark that the gradebook hides: right and wrong would give it away.
     */
    public function withoutMarks(): self
    {
        return new self($this->attempt);
    }
}
