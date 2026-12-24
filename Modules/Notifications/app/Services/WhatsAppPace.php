<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Queries\NotificationQuery;
use UnexpectedValueException;

/**
 * Keeps the university's number from looking like a machine that sends spam.
 */
final readonly class WhatsAppPace
{
    public function __construct(private Repository $cache) {}

    /**
     * Whether today's messages, in all and to this person, are used up.
     */
    public function isUsedUp(int $userId): bool
    {
        $today = Delivery::query()->on(Channel::WhatsApp)
            ->where('sent_at', '>=', now()->setTimezone(config()->string('kani.time_zone'))->startOfDay()->utc());

        return $today->count() >= config()->integer('notifications.whatsapp.daily_limit')
            || $today->whereHas('notification', fn (NotificationQuery $query): NotificationQuery => $query->of($userId))->count() >= config()->integer('notifications.whatsapp.daily_limit_per_person');
    }

    /**
     * Holds this worker until some seconds have passed since the last message, and a little longer at random. The lock
     * runs out by itself, so the pace holds even with several workers.
     */
    public function waitForTurn(): void
    {
        $seconds = config()->integer('notifications.whatsapp.seconds_between');

        if ($seconds < 1) {
            return;
        }

        $store = $this->cache->getStore();

        throw_unless($store instanceof LockProvider, UnexpectedValueException::class, 'WhatsApp needs a cache store with locks.');

        $store->lock('notifications.whatsapp.turn', $seconds + random_int(0, 2))->block(60);
    }
}
