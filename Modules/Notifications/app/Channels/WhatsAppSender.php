<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

use Illuminate\Support\Str;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Users\Data\UserContactData;

/**
 * Phones often lie where others can read them, so a message says what happened and where to look, and no more.
 */
final readonly class WhatsAppSender implements Sender
{
    private const int LENGTH = 500;

    public function __construct(private WhatsAppGateway $gateway) {}

    public function send(Delivery $delivery, MessageData $message, UserContactData $contact): Outcome
    {
        if ($contact->phone === null) {
            return Outcome::failed(Reason::NotConfigured, 'No confirmed number.');
        }

        $start = config()->string('kani.university.name')."\n";
        $end = "\n".route('notifications.open', $delivery->notification_id);
        $words = mb_trim("{$message->title}\n{$message->text}");

        // The link has to survive whole.
        return $this->gateway->send($contact->phone, $start.Str::limit($words, self::LENGTH - mb_strlen($start.$end) - 1, '…').$end);
    }
}
