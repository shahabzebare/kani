<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Services\ChannelRules;
use Modules\Notifications\Services\ChooseChannels;
use Modules\Notifications\Services\DeliveryQueue;
use Modules\Notifications\Services\LoadRecipients;
use Modules\Notifications\Services\PlannedDelivery;
use Modules\Notifications\Services\StoreDeliveries;

/**
 * Sends an urgent message by email and push when WhatsApp didn't work and neither of them has it already, even to
 * somebody who chose WhatsApp only.
 */
final readonly class FallBack
{
    /** What still counts as reaching the person. */
    private const array ALIVE = [
        DeliveryStatus::Pending,
        DeliveryStatus::Deferred,
        DeliveryStatus::Sending,
        DeliveryStatus::Sent,
    ];

    public function __construct(
        private LoadRecipients $recipients,
        private ChannelRules $rules,
        private ChooseChannels $choose,
        private StoreDeliveries $deliveries,
        private DeliveryQueue $queue,
    ) {}

    public function handle(int $deliveryId): void
    {
        $delivery = Delivery::query()->with('notification')->find($deliveryId);

        if ($delivery === null || $delivery->notification->priority !== Priority::Critical || $delivery->reason === Reason::OptedOut) {
            return;
        }

        $notification = $delivery->notification;
        $others = Delivery::query()->where('notification_id', $notification->id)->whereNot('channel', Channel::WhatsApp)->get(['channel', 'status']);

        if ($others->contains(fn (Delivery $other): bool => in_array($other->status, self::ALIVE, true))) {
            return;
        }

        $person = $this->recipients->of([$notification->user_id], $notification->type_key, null)[$notification->user_id] ?? null;

        if ($person === null) {
            return;
        }

        $rules = $this->rules->of($notification->type_key) ?? [];
        $planned = [];

        foreach ([Channel::Email, Channel::Push] as $channel) {
            $isTried = $others->contains(fn (Delivery $other): bool => $other->channel === $channel);

            if (! $isTried && ($rules[$channel->value] ?? ChannelRule::Off) !== ChannelRule::Off && $this->choose->canReach($person, $channel)) {
                foreach ($channel === Channel::Push ? $person->deviceIds : [null] as $deviceId) {
                    $planned[] = new PlannedDelivery($channel, reason: Reason::Fallback, deviceId: $deviceId);
                }
            }
        }

        foreach ($this->deliveries->store([$notification->id => $planned]) as $row) {
            $this->queue->push([$row['id']], $row['channel'], Priority::Critical);
        }
    }
}
