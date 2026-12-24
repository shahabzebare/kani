<?php

declare(strict_types=1);

namespace Modules\Notifications\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Notifications\Queries\NotificationSettingsQuery;

/**
 * When and how one person wants to be reached. People who never changed anything have no row.
 *
 * @property-read int $user_id
 * @property-read string $email_digest "off" or "daily"
 * @property-read int $digest_hour in the person's own time zone
 * @property-read bool $quiet_hours_enabled
 * @property-read string|null $quiet_from "23:00:00"
 * @property-read string|null $quiet_to
 * @property-read CarbonImmutable|null $paused_until
 * @property-read CarbonImmutable|null $email_invalid_at
 * @property-read CarbonImmutable|null $whatsapp_opted_in_at
 * @property-read CarbonImmutable|null $whatsapp_opted_out_at
 *
 * @method static NotificationSettingsQuery query()
 */
#[Table(name: 'user_notification_settings', key: 'user_id', incrementing: false)]
#[UseEloquentBuilder(NotificationSettingsQuery::class)]
final class NotificationSettings extends Model
{
    public const null CREATED_AT = null;

    /** @var array<string, mixed> */
    protected $attributes = ['email_digest' => 'off', 'digest_hour' => 17, 'quiet_hours_enabled' => false];

    public function wantsSummary(): bool
    {
        return $this->email_digest === 'daily';
    }

    public function wantsWhatsApp(): bool
    {
        return $this->whatsapp_opted_in_at !== null && $this->whatsapp_opted_out_at === null;
    }

    public function isPaused(): bool
    {
        return $this->paused_until?->isFuture() === true;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'quiet_hours_enabled' => 'boolean',
            'paused_until' => 'immutable_datetime',
            'email_invalid_at' => 'immutable_datetime',
            'whatsapp_opted_in_at' => 'immutable_datetime',
            'whatsapp_opted_out_at' => 'immutable_datetime',
            'whatsapp_last_inbound_at' => 'immutable_datetime',
        ];
    }
}
