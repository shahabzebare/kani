<?php

declare(strict_types=1);

namespace Modules\Assignments\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Students have less time than they thought, or a deadline where there was none.
 */
final readonly class DueDateMovedEarlier implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $studentIds  active students who have not handed in their work
     */
    public function __construct(
        public int $courseId,
        public int $assignmentId,
        public int $actorId,
        public CarbonImmutable $dueAt,
        public array $studentIds,
    ) {}
}
