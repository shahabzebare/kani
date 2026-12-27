<?php

declare(strict_types=1);

namespace Modules\Assignments\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A teacher gave these students more time.
 */
final readonly class ExtensionGranted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        public int $courseId,
        public int $assignmentId,
        public int $actorId,
        public CarbonImmutable $dueAt,
        public array $studentIds,
    ) {}
}
