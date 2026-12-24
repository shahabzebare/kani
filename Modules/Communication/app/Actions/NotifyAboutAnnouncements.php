<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Models\Announcement;
use Modules\Communication\ReadModels\AnnouncementRecipients;
use Modules\Communication\Services\WrittenText;
use Modules\Notifications\Contracts\Notifier;
use Modules\Notifications\Data\NotificationData;

/**
 * Tells the readers of announcements whose waiting time is over, with the text as it is now.
 */
final readonly class NotifyAboutAnnouncements
{
    public function __construct(
        private AnnouncementRecipients $recipients,
        private Notifier $notifier,
        private WrittenText $text,
    ) {}

    public function handle(): void
    {
        foreach (Announcement::query()->published()->whereNull('notified_at')->where('notify_at', '<=', now())->lazyById() as $announcement) {
            // Together, so that an announcement is never marked as sent when it wasn't.
            DB::transaction(function () use ($announcement): void {
                $code = $this->recipients->courseCode($announcement);

                $this->notifier->send(new NotificationData(
                    type: $announcement->is_urgent ? 'announcement.urgent' : 'announcement.posted',
                    key: "announcement:{$announcement->id}",
                    route: 'announcements.show',
                    routeParams: ['announcement' => $announcement->id],
                    params: ['title' => $code === null ? $announcement->title : "{$code}: {$announcement->title}"],
                    actorId: $announcement->author_id,
                    courseId: $announcement->course_id,
                    subjectId: $announcement->id,
                    excerpt: $this->text->excerpt($announcement->body_text),
                ), $this->recipients->of($announcement));

                $announcement->update(['notified_at' => now()]);
            });
        }
    }
}
