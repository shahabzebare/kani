<?php

declare(strict_types=1);

namespace Modules\Notifications\Jobs;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Actions\ReceiveWhatsApp;

/**
 * Encrypted on the queue, because people may write anything to the university's number.
 */
final class RunReceiveWhatsApp implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * @param  array<array-key, mixed>  $payload
     */
    public function __construct(
        public readonly string $event,
        public readonly array $payload,
    ) {
        $this->onQueue(Queue::Notifications);
    }

    public function handle(ReceiveWhatsApp $action): void
    {
        $action->handle($this->event, $this->payload);
    }
}
