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

    public function __construct(public readonly int $assignmentId)
    {
        $this->onQueue(Queue::Grades);
    }

    public function uniqueId(): string
    {
        return (string) $this->assignmentId;
    }

    public function handle(RecalculatePenalties $action): void
    {
        $action->handle($this->assignmentId);
    }
}
