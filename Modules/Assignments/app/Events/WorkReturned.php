<?php

declare(strict_types=1);

namespace Modules\Assignments\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A teacher gave submitted work back, so that these students can change it and submit again.
 */
final readonly class WorkReturned implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        public int $courseId,
        public int $assignmentId,
        public array $studentIds,
    ) {}
}
