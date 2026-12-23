<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

/**
 * What PostgreSQL doesn't have yet of one attempt.
 */
final readonly class Snapshot
{
    /**
     * @param  list<Change>  $changes
     */
    public function __construct(
        public int $attemptId,
        public int $seq,
        public int $page,
        /** Milliseconds, 0 when nothing was saved. */
        public int $savedAt,
        public array $changes,
    ) {}
}
