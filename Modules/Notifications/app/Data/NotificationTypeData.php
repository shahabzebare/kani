<?php

declare(strict_types=1);

namespace Modules\Notifications\Data;

use Modules\Notifications\Enums\Category;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Enums\Priority;
use Spatie\LaravelData\Data;

/**
 * One kind of notification.
 *
 * Its texts are "{$texts}.name" for the preferences page, "{$texts}.title" and "{$texts}.text". Title and text are shown
 * on lock screens and in WhatsApp, so they must never hold a mark, feedback, a private reply or another student's name.
 */
final class NotificationTypeData extends Data
{
    public function __construct(
        /** Such as "announcement.posted". Never change it once it is in use. */
        public readonly string $key,
        /** Where the texts are, such as "communication.notify.announcement_posted". */
        public readonly string $texts,
        public readonly Category $category,
        /** What the university starts with. Null when the type can't use the channel at all. */
        public readonly ?ChannelRule $email,
        public readonly ?ChannelRule $push,
        public readonly ?ChannelRule $whatsApp = null,
        public readonly Priority $priority = Priority::Normal,
        /** Whether it may wait for the daily summary of people who chose one. */
        public readonly bool $inSummary = false,
        /** Whether the person who caused it is told too, as for a receipt. */
        public readonly bool $tellsActor = false,
    ) {}
}
