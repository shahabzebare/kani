<?php

declare(strict_types=1);

namespace Modules\Assignments\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Modules\Assignments\Enums\ReminderType;

/**
 * These students have not handed in their work, and the deadline is near or has just passed. Sent once for each deadline.
 */
final readonly class DeadlineReminderDue implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        public int $courseId,
        public int $assignmentId,
        public ReminderType $type,
        public CarbonImmutable $dueAt,
        public array $studentIds,
    ) {}
}
