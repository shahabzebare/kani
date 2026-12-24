<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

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
        public readonly bool $marks = false,
        public readonly bool $feedback = false,
        public readonly bool $rightAnswer = false,
    ) {}

    public static function everything(): self
    {
        return new self(true, true, true, true, true);
    }

    /**
     * For a mark that the gradebook hides: right and wrong would give it away.
     */
    public function withoutMarks(): self
    {
        return new self($this->attempt);
    }
}
