<?php

declare(strict_types=1);

namespace Modules\Notifications\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Actions\NotifyPeople;
use Modules\Notifications\Data\NotificationData;

#[Tries(5)]
#[Backoff([5, 30, 120, 600])]
final class RunNotifyPeople implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public readonly NotificationData $notification,
        public readonly array $userIds,
    ) {
        $this->onQueue(Queue::Notifications);
    }

    public function handle(NotifyPeople $action): void
    {
        $action->handle($this->notification, $this->userIds);
    }
}
