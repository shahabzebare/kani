<?php

declare(strict_types=1);

namespace Modules\Notifications\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Actions\SendSummary;

/**
 * Tried once. What could not be sent waits for the next hourly run.
 */
#[Tries(1)]
final class RunSendSummary implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $userId)
    {
        $this->onQueue(Queue::Deliveries);
    }

    public function handle(SendSummary $action): void
    {
        $action->handle($this->userId);
    }
}
