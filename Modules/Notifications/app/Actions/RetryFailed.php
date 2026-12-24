<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Services\DeliveryQueue;

/**
 * Sends again what failed on one channel in the last day because the other side was down. Messages that may have arrived
 * are left alone.
 */
final readonly class RetryFailed
{
    private const int AT_ONCE = 10000;

    public function __construct(private DeliveryQueue $queue) {}

    /**
     * @return int how many are on their way again
     */
    public function handle(Channel $channel): int
    {
        $ids = Delivery::query()->on($channel)->withStatus(DeliveryStatus::Failed)
            ->where('reason', Reason::ProviderError)
            ->where('updated_at', '>', now()->subDay())
            ->orderBy('id')
            ->limit(self::AT_ONCE)
            ->pluck('id')
            ->all();
        $ids = array_values(array_filter($ids, is_int(...)));

        Delivery::query()->whereIntegerInRaw('id', $ids)->withStatus(DeliveryStatus::Failed)->update([
            'status' => DeliveryStatus::Pending,
            'reason' => null,
            'attempts' => 0,
            'email_digest_id' => null,
        ]);
        $this->queue->push($ids, $channel, Priority::Normal);

        return count($ids);
    }
}
