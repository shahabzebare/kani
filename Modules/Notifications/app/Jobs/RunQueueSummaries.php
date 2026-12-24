<?php

declare(strict_types=1);

namespace Modules\Notifications\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Actions\QueueSummaries;

#[Tries(1)]
#[UniqueFor(600)]
final class RunQueueSummaries implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(Queue::Notifications);
    }

    public function handle(QueueSummaries $action): void
    {
        $action->handle();
    }
}
