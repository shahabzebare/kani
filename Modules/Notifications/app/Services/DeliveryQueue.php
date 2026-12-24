<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\Queue as Queues;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Jobs\RunSendDelivery;

/**
 * Hands messages to the workers. Whole classes wait on a queue of their own, and urgent messages pass them.
 */
final readonly class DeliveryQueue
{
    /**
     * @param  list<int>  $deliveryIds
     */
    public function push(array $deliveryIds, Channel $channel, Priority $priority): void
    {
        if ($deliveryIds === []) {
            return;
        }

        $queue = match (true) {
            $channel === Channel::WhatsApp => Queue::WhatsApp,
            $priority === Priority::Critical => Queue::Notifications,
            default => Queue::Deliveries,
        };

        // One round trip to Redis for the whole class.
        Queues::bulk(array_map(fn (int $id): RunSendDelivery => new RunSendDelivery($id)->onQueue($queue), $deliveryIds), '', $queue->value);
    }
}
