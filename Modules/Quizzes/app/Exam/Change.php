<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

/**
 * An answer and a flag that PostgreSQL doesn't have yet.
 */
final readonly class Change
{
    public function __construct(
        public int $position,
        /** As it is in Redis: "seq:json", or empty when only the flag changed. */
        public string $answer,
        public string $flag,
    ) {}

    /**
     * JSON of the answer, "null" for one that was cleared, or null when it wasn't touched.
     */
    public function response(): ?string
    {
        return $this->answer === '' ? null : mb_substr($this->answer, (int) mb_strpos($this->answer, ':') + 1);
    }
}
