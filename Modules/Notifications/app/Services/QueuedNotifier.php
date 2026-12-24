<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\Queue as Queues;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Jobs\RunNotifyPeople;

final readonly class QueuedNotifier implements Notifier
{
    private const int PEOPLE_PER_JOB = 500;

    public function __construct(private Catalogue $catalogue) {}

    public function send(NotificationData $notification, array $userIds): void
    {
        // A wrong key should fail where the mistake is, not later on a queue.
        $this->catalogue->get($notification->type);

        $people = array_values(array_unique($userIds));

        if ($people !== []) {
            Queues::bulk(
                array_map(fn (array $ids): RunNotifyPeople => new RunNotifyPeople($notification, $ids), array_chunk($people, self::PEOPLE_PER_JOB)),
                '',
                Queue::Notifications->value,
            );
        }
    }
}
