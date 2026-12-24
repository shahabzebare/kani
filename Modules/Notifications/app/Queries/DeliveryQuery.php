<?php

declare(strict_types=1);

namespace Modules\Notifications\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Models\Delivery;

/**
 * @extends Builder<Delivery>
 */
final class DeliveryQuery extends Builder
{
    public function on(Channel $channel): self
    {
        return $this->where('channel', $channel);
    }

    public function withStatus(DeliveryStatus $status): self
    {
        return $this->where('status', $status);
    }

    /**
     * Takes a pending message for this worker. False when another one was faster, so nothing is ever sent by two.
     */
    public function claim(int $id): bool
    {
        return $this->whereKey($id)->withStatus(DeliveryStatus::Pending)->toBase()->update([
            'status' => DeliveryStatus::Sending->value,
            'attempts' => $this->raw('attempts + 1'),
            'updated_at' => now(),
        ]) === 1;
    }

    public function ofUser(int $userId): self
    {
        return $this->whereHas('notification', fn (NotificationQuery $query): NotificationQuery => $query->of($userId));
    }
}
