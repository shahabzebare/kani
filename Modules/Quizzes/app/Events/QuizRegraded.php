<?php

declare(strict_types=1);

namespace Modules\Quizzes\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A teacher corrected the marks of a quiz, and these students had seen a mark that is different now.
 *
 * Nothing is sent when nobody had. Say no numbers in a message that others may read, such as one on a lock screen.
 */
final readonly class QuizRegraded implements ShouldDispatchAfterCommit
{
    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        public int $courseId,
        public int $quizId,
        public int $regradeId,
        public array $studentIds,
    ) {}
}
