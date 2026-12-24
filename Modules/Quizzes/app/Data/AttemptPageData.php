<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * Everything the attempt page needs to work, also while it is offline. Times are in milliseconds.
 */
final class AttemptPageData extends Data
{
    /**
     * @param  list<PaperQuestionData>  $questions  all of them, or one page when the quiz has a fixed order
     * @param  list<array{position: int, page: int}>  $places
     * @param  array<int, array{seq: int, value: mixed}>  $answers  keyed by position, with the save each came with
     * @param  list<int>  $flags  positions
     */
    public function __construct(
        public readonly int $id,
        /** Allows this page, and no other, to save. */
        public readonly string $token,
        public readonly int $seq,
        public readonly int $now,
        /** 0 without one. */
        public readonly int $deadline,
        public readonly int $allowance,
        public readonly int $page,
        public readonly bool $isSequential,
        public readonly bool $isPreview,
        public readonly array $questions,
        public readonly array $places,
        public readonly array $answers,
        public readonly array $flags,
    ) {}
}
