<?php

declare(strict_types=1);

namespace Modules\Notifications\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Queue;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Models\PushSubscription;
use Modules\Users\Events\AccountAnonymised;
use Modules\Users\Events\PasswordChanged;

#[\Illuminate\Queue\Attributes\Queue(Queue::Notifications->value)]
final class AccountNotices implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(private readonly Notifier $notifier) {}

    public function passwordChanged(PasswordChanged $event): void
    {
        $this->notifier->send(new NotificationData('account.password_changed', (string) $this->job?->uuid(), 'settings', actorId: $event->actorId), [$event->userId]);
    }

    /**
     * What a person was told, and the devices they were told on, are personal data too.
     */
    public function anonymised(AccountAnonymised $event): void
    {
        DB::transaction(function () use ($event): void {
            Notification::query()->of($event->userId)->delete();
            PushSubscription::query()->of($event->userId)->delete();
            NotificationSettings::query()->whereKey($event->userId)->delete();
            DB::table('notification_preferences')->where('user_id', $event->userId)->delete();
            DB::table('course_notification_mutes')->where('user_id', $event->userId)->delete();
        });
    }
}
