<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Modules\Quizzes\Enums\SaveStatus;
use Spatie\LaravelData\Data;

/**
 * The answer to a save. Times are in milliseconds.
 */
final class SaveReplyData extends Data
{
    /**
     * @param  list<int>  $refused  positions whose answer can't be one; everything else was saved
     * @param  list<PaperQuestionData>  $questions  the next page, when it is only shown after the one before
     */
    public function __construct(
        public readonly SaveStatus $status,
        public readonly int $seq = 0,
        public readonly int $now = 0,
        /** 0 without one. */
        public readonly int $deadline = 0,
        public readonly int $page = 0,
        public readonly array $refused = [],
        public readonly array $questions = [],
    ) {}
}
