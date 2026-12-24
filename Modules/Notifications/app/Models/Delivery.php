<?php

declare(strict_types=1);

namespace Modules\Notifications\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Queries\DeliveryQuery;

/**
 * One message on one channel, and on one device for push.
 *
 * @property-read int $id
 * @property-read int $notification_id
 * @property-read int|null $push_subscription_id
 * @property-read Channel $channel
 * @property-read DeliveryStatus $status
 * @property-read Reason|null $reason
 * @property-read int $attempts
 * @property-read CarbonImmutable|null $scheduled_at
 * @property-read CarbonImmutable|null $sent_at
 * @property-read CarbonImmutable|null $delivered_at
 * @property-read CarbonImmutable|null $read_at
 * @property-read CarbonImmutable $created_at
 * @property-read string|null $provider_message_id
 * @property-read string|null $last_error
 * @property-read Notification $notification
 *
 * @method static DeliveryQuery query()
 */
#[Table(name: 'notification_deliveries')]
#[UseEloquentBuilder(DeliveryQuery::class)]
final class Delivery extends Model
{
    /**
     * @return BelongsTo<Notification, $this>
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => DeliveryStatus::class,
            'reason' => Reason::class,
            'scheduled_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'read_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
