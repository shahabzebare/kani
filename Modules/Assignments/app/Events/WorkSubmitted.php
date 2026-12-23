<?php

declare(strict_types=1);

namespace Modules\Assignments\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A student handed in work. The student gets a receipt, and $notifyGraders says whether the graders hear about it too.
 */
final readonly class WorkSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $courseId,
        public int $assignmentId,
        public int $studentId,
        public int $submissionId,
        public CarbonImmutable $submittedAt,
        public int $lateBySeconds,
        public string $receiptCode,
        public bool $notifyGraders,
    ) {}
}
