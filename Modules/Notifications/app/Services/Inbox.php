<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Locale;
use Modules\Notifications\Data\InboxFilterData;
use Modules\Notifications\Data\NotificationRowData;
use Modules\Notifications\Models\Notification;
use Modules\Users\Contracts\UserContacts;

/**
 * A person's list, in the language they read now.
 */
final readonly class Inbox
{
    private const int PER_PAGE = 20;

    public function __construct(
        private WriteMessage $write,
        private Catalogue $catalogue,
        private UserContacts $contacts,
    ) {}

    /**
     * @return array{rows: list<NotificationRowData>, next: int|null} "next" is where the older ones begin
     */
    public function page(int $userId, InboxFilterData $filter): array
    {
        $query = Notification::query()->of($userId)->orderByDesc('id')->limit(self::PER_PAGE + 1);

        if ($filter->unread) {
            $query->unread();
        }

        if ($filter->before !== null) {
            $query->where('id', '<', $filter->before);
        }

        $found = $query->get();
        $shown = $found->take(self::PER_PAGE);
        $locale = Locale::from(app()->getLocale());
        $timeZone = ($this->contacts->findMany([$userId])[$userId] ?? null)->timeZone ?? config()->string('kani.time_zone');
        $muted = DB::table('course_notification_mutes')->where('user_id', $userId)->pluck('course_id')->all();

        return [
            'rows' => array_values($shown->map(fn (Notification $notification): NotificationRowData => $this->row($notification, $locale, $timeZone, in_array($notification->course_id, $muted, true)))->all()),
            'next' => $found->count() > self::PER_PAGE ? $shown->last()?->id : null,
        ];
    }

    private function row(Notification $notification, Locale $locale, string $timeZone, bool $isMuted): NotificationRowData
    {
        $message = $this->write->of($notification, $locale, $timeZone);

        return new NotificationRowData(
            id: $notification->id,
            title: $message->title,
            text: $message->text,
            excerpt: $message->excerpt,
            category: $this->catalogue->find($notification->type_key)?->category,
            priority: $notification->priority,
            createdAt: $notification->created_at->toIso8601String(),
            isRead: $notification->read_at !== null,
            url: route('notifications.open', $notification->id, false),
            muteUrl: $notification->course_id === null ? null : route('notifications.courses.update', $notification->course_id, false),
            isMuted: $isMuted,
        );
    }
}
