<?php

declare(strict_types=1);

namespace Modules\Notifications\Contracts;

use Modules\Notifications\Data\NotificationTypeData;

/**
 * Adds a module's kinds of notification. They appear in everyone's preferences and in the university's rules.
 *
 * Tag the implementation with this interface's name in the module's service provider:
 * $this->app->tag(CommunicationNotifications::class, ProvidesNotificationTypes::class);
 *
 * The table of types is brought up to date after every "php artisan migrate", also when no migration is waiting.
 */
interface ProvidesNotificationTypes
{
    /**
     * @return list<NotificationTypeData>
     */
    public function types(): array;

    /**
     * Asked once more just before a message leaves by email, push or WhatsApp, which can be hours later because of
     * quiet hours. False when it no longer makes sense, such as a reminder for work that was handed in meanwhile.
     *
     * Whether the person may still open the course and the content item is checked already.
     *
     * @param  string  $type  the key of one of your types
     */
    public function stillApplies(string $type, ?int $subjectId, int $userId): bool;
}
