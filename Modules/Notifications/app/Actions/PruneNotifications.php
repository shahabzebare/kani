<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Database\Eloquent\Builder;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\Notification;

/**
 * Deletes old notifications a few thousand at a time, so that nobody waits for a lock.
 */
final readonly class PruneNotifications
{
    private const int AT_ONCE = 5000;

    public function handle(): void
    {
        $read = now()->subDays(config()->integer('notifications.keep_read_days'));

        $this->delete(Notification::query()->where('created_at', '<', now()->subDays(config()->integer('notifications.keep_days'))));
        $this->delete(Notification::query()->where('created_at', '<', $read)->where('read_at', '<', $read));
        $this->delete(Delivery::query()->where('created_at', '<', now()->subDays(config()->integer('notifications.keep_deliveries_days'))));
    }

    /**
     * @param  Builder<Notification>|Builder<Delivery>  $old
     */
    private function delete(Builder $old): void
    {
        do {
            $deleted = $old->getModel()->newQuery()->whereIn('id', $old->clone()->select('id')->limit(self::AT_ONCE))->toBase()->delete();
        } while ($deleted === self::AT_ONCE);
    }
}
