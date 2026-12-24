<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Carbon\CarbonImmutable;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;

/**
 * A message that is about to be written into the list of what has to go out.
 */
final readonly class PlannedDelivery
{
    public function __construct(
        public Channel $channel,
        public DeliveryStatus $status = DeliveryStatus::Pending,
        public ?Reason $reason = null,
        public ?CarbonImmutable $scheduledAt = null,
        public ?int $deviceId = null,
    ) {}
}
