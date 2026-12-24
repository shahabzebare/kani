<?php

declare(strict_types=1);

namespace Modules\Sis\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Sis\Actions\FailSync;
use Modules\Sis\Actions\RunHeldRemovals;
use Modules\Sis\Enums\SyncFailure;

/**
 * Runs on the "long" queue connection, because a large university takes longer than other jobs may.
 */
#[FailOnTimeout]
#[Timeout(3600)]
#[Tries(1)]
final class RunHeldRemovalsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $runId)
    {
        $this->onConnection('long')->onQueue(Queue::Sis);
    }

    public function handle(RunHeldRemovals $action): void
    {
        $action->handle($this->runId);
    }

    /**
     * The worker ran out of time or was stopped.
     */
    public function failed(): void
    {
        resolve(FailSync::class)->handle($this->runId, SyncFailure::Interrupted);
    }
}
