<?php

declare(strict_types=1);

namespace Modules\Notifications\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Modules\Notifications\Actions\SendDelivery;

/**
 * Tried once. SendDelivery itself plans the next try, and RunReleaseDeliveries finds what was lost with a worker.
 */
#[Tries(1)]
final class RunSendDelivery implements ShouldQueue
{
    use Queueable;

    /**
     * @param  int  $collapsed  more than one when this push stands for all that waited for the same device
     */
    public function __construct(
        public readonly int $deliveryId,
        public readonly int $collapsed = 1,
    ) {}

    public function handle(SendDelivery $action): void
    {
        $action->handle($this->deliveryId, $this->collapsed);
    }
}
