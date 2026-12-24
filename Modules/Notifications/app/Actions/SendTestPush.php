<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Modules\Notifications\Channels\PushSender;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Models\PushSubscription;
use Modules\Notifications\Services\PushKeys;
use Modules\Notifications\Services\WriteMessage;
use Modules\Users\Contracts\UserContacts;

/**
 * Sends one message to a device while its owner is looking, so that they see at once whether it works.
 */
final readonly class SendTestPush
{
    public function __construct(
        private PushSender $push,
        private PushKeys $keys,
        private UserContacts $contacts,
        private WriteMessage $write,
    ) {}

    public function handle(PushSubscription $device): bool
    {
        $contact = $this->contacts->findMany([$device->user_id])[$device->user_id] ?? null;

        if ($contact === null || ! $this->keys->areSet()) {
            return false;
        }

        $message = new MessageData(
            title: $this->write->text('notifications.push.test_title', [], $contact->locale),
            text: $this->write->text('notifications.push.test_text', [], $contact->locale),
            excerpt: null,
        );

        return $this->push->push($device, 'test', $message, route('notifications.settings'), $contact, Priority::Normal)->isSent;
    }
}
