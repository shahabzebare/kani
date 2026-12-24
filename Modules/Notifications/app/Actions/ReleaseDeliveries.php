<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Jobs\RunSendDelivery;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Services\DeliveryQueue;

/**
 * Sends what had to wait until now, and picks up what a stopped worker left behind.
 */
final readonly class ReleaseDeliveries
{
    private const int AT_ONCE = 2000;

    /** A device gets this many messages when its quiet hours end. More become one. */
    private const int ONE_BY_ONE = 5;

    /** Longer than the queue is likely to be. Nothing is sent twice if it is not, the extra job finds nothing to do. */
    private const int LOST_AFTER_MINUTES = 30;

    /** Much longer than any try takes. */
    private const int BROKEN_AFTER_MINUTES = 10;

    public function __construct(
        private DeliveryQueue $queue,
        private FallBack $fallBack,
    ) {}

    public function handle(): void
    {
        $this->giveUpBroken();
        $this->queueAgain();
        $this->releaseDue();
    }

    private function releaseDue(): void
    {
        /** @var list<object{id: int, channel: string, reason: string|null, device: int|null, priority: string}> $rows */
        $rows = DB::select(<<<'SQL'
            update notification_deliveries as d set status = 'pending', updated_at = now()
            from notifications as n
            where n.id = d.notification_id and d.status = 'deferred' and d.id in (
              select id from notification_deliveries where status = 'deferred' and scheduled_at <= ?
              order by scheduled_at limit ? for update skip locked
            )
            returning d.id, d.channel, d.reason, d.push_subscription_id as device, n.priority
            SQL, [now(), self::AT_ONCE], useReadPdo: false);

        $rows = $this->collapse($rows);

        $groups = [];

        foreach ($rows as $row) {
            $groups[$row->channel][$row->priority][] = $row->id;
        }

        $this->pushGroups($groups);
    }

    /**
     * @param  list<object{id: int, channel: string, reason: string|null, device: int|null, priority: string}>  $rows
     * @return list<object{id: int, channel: string, reason: string|null, device: int|null, priority: string}> what is left to send one by one
     */
    private function collapse(array $rows): array
    {
        $byDevice = [];

        foreach ($rows as $row) {
            if ($row->device !== null && $row->reason === Reason::QuietHours->value) {
                $byDevice[$row->device][] = $row->id;
            }
        }

        $gone = [];

        foreach ($byDevice as $ids) {
            if (count($ids) <= self::ONE_BY_ONE) {
                continue;
            }

            // The newest speaks for all of them.
            $newest = max($ids);
            Delivery::query()->whereIntegerInRaw('id', array_diff($ids, [$newest]))->update(['status' => DeliveryStatus::Skipped, 'reason' => Reason::Collapsed]);
            dispatch(new RunSendDelivery($newest, count($ids))->onQueue(Queue::Deliveries));
            array_push($gone, ...$ids);
        }

        return array_values(array_filter($rows, fn (object $row): bool => ! in_array($row->id, $gone, true)));
    }

    private function queueAgain(): void
    {
        $lost = Delivery::query()->with('notification')->withStatus(DeliveryStatus::Pending)
            ->where('updated_at', '<', now()->subMinutes(self::LOST_AFTER_MINUTES))
            ->oldest('updated_at')
            ->limit(self::AT_ONCE)
            ->get();
        $groups = [];

        foreach ($lost as $delivery) {
            $groups[$delivery->channel->value][$delivery->notification->priority->value][] = $delivery->id;
        }

        Delivery::query()->whereKey($lost->modelKeys())->update(['updated_at' => now()]);
        $this->pushGroups($groups);
    }

    /**
     * A worker stopped in the middle of these. A push message may go again, because it replaces itself on the device.
     * For the others nobody can know, and a missing message is better than the same one twice.
     */
    private function giveUpBroken(): void
    {
        DB::table('email_digests')->where('status', 'sending')
            ->where('created_at', '<', now()->subMinutes(self::BROKEN_AFTER_MINUTES))
            ->update(['status' => 'failed']);

        $broken = Delivery::query()->withStatus(DeliveryStatus::Sending)
            ->where('updated_at', '<', now()->subMinutes(self::BROKEN_AFTER_MINUTES))
            ->limit(self::AT_ONCE)
            ->get();

        foreach ($broken as $delivery) {
            if ($delivery->channel === Channel::Push) {
                $delivery->update(['status' => DeliveryStatus::Deferred, 'reason' => Reason::ProviderError, 'scheduled_at' => now()]);

                continue;
            }

            $delivery->update(['status' => DeliveryStatus::Failed, 'reason' => Reason::Unconfirmed]);

            if ($delivery->channel === Channel::WhatsApp) {
                $this->fallBack->handle($delivery->id);
            }
        }
    }

    /**
     * @param  array<string, array<string, list<int>>>  $groups  ids, keyed by channel and priority
     */
    private function pushGroups(array $groups): void
    {
        foreach ($groups as $channel => $priorities) {
            foreach ($priorities as $priority => $ids) {
                $this->queue->push($ids, Channel::from($channel), Priority::from($priority));
            }
        }
    }
}
