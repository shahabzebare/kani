<?php

declare(strict_types=1);

namespace Modules\Assignments\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Assignments\Actions\RecalculatePenalties;
use Modules\Core\Enums\Queue;

final class RunRecalculatePenalties implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>|null  $studentIds  null for everyone
     */
    public function __construct(
        public readonly int $assignmentId,
        public readonly ?array $studentIds = null,
    ) {
        $this->onQueue(Queue::Grades);
    }

    public function uniqueId(): string
    {
        return $this->studentIds === null ? (string) $this->assignmentId : $this->assignmentId.':'.hash('xxh128', implode(',', $this->studentIds));
    }

    public function handle(RecalculatePenalties $action): void
    {
        $action->handle($this->assignmentId, $this->studentIds);
    }
}
