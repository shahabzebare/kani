<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\DiscussionPost;
use Modules\Notifications\Contracts\ProvidesNotificationTypes;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Enums\Category;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Enums\Priority;

final readonly class CommunicationNotifications implements ProvidesNotificationTypes
{
    public function types(): array
    {
        return [
            new NotificationTypeData(
                key: 'announcement.posted',
                texts: 'announcements.notify.posted',
                category: Category::Announcements,
                // Nobody can say afterwards that they were never told.
                email: ChannelRule::Required,
                push: ChannelRule::DefaultOn,
                whatsApp: ChannelRule::DefaultOff,
            ),
            new NotificationTypeData(
                key: 'announcement.urgent',
                texts: 'announcements.notify.urgent',
                category: Category::Announcements,
                email: ChannelRule::Required,
                push: ChannelRule::DefaultOn,
                whatsApp: ChannelRule::DefaultOn,
                priority: Priority::Critical,
            ),
            new NotificationTypeData(
                key: 'discussion.topic_started',
                texts: 'discussions.notify.topic',
                category: Category::Discussions,
                email: ChannelRule::DefaultOff,
                push: ChannelRule::DefaultOn,
                inSummary: true,
            ),
            new NotificationTypeData(
                key: 'discussion.reply_posted',
                texts: 'discussions.notify.reply',
                category: Category::Discussions,
                email: ChannelRule::DefaultOff,
                push: ChannelRule::DefaultOn,
                inSummary: true,
            ),
        ];
    }

    public function stillApplies(string $type, ?int $subjectId, int $userId): bool
    {
        return str_starts_with($type, 'announcement.')
            ? Announcement::query()->published()->whereKey($subjectId)->exists()
            : DiscussionPost::query()->readable()->whereKey($subjectId)->whereRelation('thread', 'deleted_at', null)->exists();
    }
}
