<?php

declare(strict_types=1);

namespace Modules\Users\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Users\Actions\SendActivationLink;

/**
 * Carries ids only: a link is made at the moment it is sent, so none ever waits in Redis. When a worker is stopped, the
 * job starts again and leaves out those who have their link.
 */
#[Tries(3)]
final class RunSendActivationLinks implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public readonly int $runId,
        public readonly array $userIds,
    ) {
        $this->onQueue(Queue::Deliveries);
    }

    public function handle(SendActivationLink $action): void
    {
        foreach ($this->userIds as $userId) {
            $action->handle($this->runId, $userId);
        }
    }
}
