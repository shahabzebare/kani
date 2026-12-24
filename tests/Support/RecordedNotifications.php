<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;

/**
 * Keeps what would be sent, so that a test can look at it.
 */
final class RecordedNotifications implements Notifier
{
    /**
     * @var list<array{notification: NotificationData, userIds: list<int>}>
     */
    public array $sent = [];

    /**
     * Takes the place of the real one for this test.
     */
    public static function start(): self
    {
        $recorder = new self;
        app()->instance(Notifier::class, $recorder);

        return $recorder;
    }

    public function send(NotificationData $notification, array $userIds): void
    {
        $this->sent[] = ['notification' => $notification, 'userIds' => $userIds];
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_map(fn (array $sent): string => $sent['notification']->type, $this->sent);
    }

    /**
     * Who the last one went to.
     *
     * @return list<int>
     */
    public function lastReaders(): array
    {
        return array_last($this->sent)['userIds'] ?? [];
    }
}
