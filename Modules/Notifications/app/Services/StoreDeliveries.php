<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\DB;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;

final readonly class StoreDeliveries
{
    /**
     * Writes all of them with one query.
     *
     * @param  array<int, list<PlannedDelivery>>  $planned  keyed by notification id
     * @return list<array{id: int, channel: Channel, status: DeliveryStatus}>
     */
    public function store(array $planned): array
    {
        $rows = [];

        foreach ($planned as $notificationId => $deliveries) {
            foreach ($deliveries as $delivery) {
                $rows[] = [
                    'notification_id' => $notificationId,
                    'push_subscription_id' => $delivery->deviceId,
                    'channel' => $delivery->channel->value,
                    'status' => $delivery->status->value,
                    'reason' => $delivery->reason?->value,
                    'scheduled_at' => $delivery->scheduledAt?->toIso8601String(),
                ];
            }
        }

        if ($rows === []) {
            return [];
        }

        $stored = DB::select(<<<'SQL'
            insert into notification_deliveries (notification_id, push_subscription_id, channel, status, reason, scheduled_at)
            select * from jsonb_to_recordset(?::jsonb)
                as d (notification_id bigint, push_subscription_id bigint, channel text, status text, reason text, scheduled_at timestamptz)
            returning id, channel, status
            SQL, [json_encode($rows, JSON_THROW_ON_ERROR)], useReadPdo: false);

        /** @var list<object{id: int, channel: string, status: string}> $stored */
        return array_map(fn (object $row): array => [
            'id' => $row->id,
            'channel' => Channel::from($row->channel),
            'status' => DeliveryStatus::from($row->status),
        ], $stored);
    }
}
