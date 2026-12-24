<?php

declare(strict_types=1);

namespace Modules\Notifications\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Notifications\Queries\PushSubscriptionQuery;

/**
 * A browser on a device that asked for push messages.
 *
 * @property-read int $id
 * @property-read int $user_id
 * @property-read string $endpoint
 * @property-read string $p256dh
 * @property-read string $auth
 * @property-read string $device_label
 * @property-read CarbonImmutable|null $last_success_at
 * @property-read CarbonImmutable $created_at
 *
 * @method static PushSubscriptionQuery query()
 */
#[Hidden(['p256dh', 'auth'])]
#[UseEloquentBuilder(PushSubscriptionQuery::class)]
final class PushSubscription extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['last_success_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
