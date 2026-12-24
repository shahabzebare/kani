<?php

declare(strict_types=1);

namespace Modules\Assignments\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * These students can see their grade and feedback from now on, or a grade they could already see has changed.
 *
 * MarksReleased of the gradebook follows for the same students, but not for feedback alone and not for changes, and it
 * doesn't know whether the teacher wants to tell them. Listen to only one of the two for an assignment.
 *
 * Only sent for students who should hear about it. Say no numbers in a message that others may read, such as one on a
 * lock screen.
 */
final readonly class GradesReleased implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        public int $courseId,
        public int $assignmentId,
        public array $studentIds,
        public bool $isChange,
    ) {}
}
