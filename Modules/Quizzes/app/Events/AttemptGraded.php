<?php

declare(strict_types=1);

namespace Modules\Quizzes\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Every question of an attempt has a mark. It is sent again when a mark changes later. The student may not be allowed
 * to see the mark yet: for that, listen to MarksReleased of the gradebook.
 */
final readonly class AttemptGraded implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $attemptId,
        public int $quizId,
        public int $userId,
    ) {}
}
