<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\PushSubscription;
use Modules\Notifications\Services\PushKeys;
use Modules\Users\Data\UserContactData;
use Psr\Http\Client\ClientInterface;

/**
 * Sends to one device through the browser's push service. The text is encrypted for that device. It still appears on a
 * locked screen, so it is only ever the title and the short text.
 */
final readonly class PushSender implements Sender
{
    private const int TITLE_LENGTH = 100;

    private const int TEXT_LENGTH = 120;

    public function __construct(
        private PushKeys $keys,
        private ClientInterface $client,
    ) {}

    public function send(Delivery $delivery, MessageData $message, UserContactData $contact): Outcome
    {
        $device = PushSubscription::query()->find($delivery->push_subscription_id);

        if ($device === null) {
            return Outcome::failed(Reason::SubscriptionGone, 'The device was removed.');
        }

        return $this->push(
            $device,
            // The same on every try. If a message does arrive twice, it replaces itself without a second sound.
            "n{$delivery->notification_id}",
            $message,
            route('notifications.open', $delivery->notification_id),
            $contact,
            $delivery->notification->priority,
        );
    }

    public function push(PushSubscription $device, string $tag, MessageData $message, string $url, UserContactData $contact, Priority $priority): Outcome
    {
        $factory = new HttpFactory;
        $push = new WebPush(['VAPID' => $this->keys->all()], client: $this->client, requestFactory: $factory, streamFactory: $factory);

        $report = $push->sendOneNotification(
            Subscription::create(['endpoint' => $device->endpoint, 'keys' => ['p256dh' => $device->p256dh, 'auth' => $device->auth], 'contentEncoding' => 'aes128gcm']),
            json_encode([
                'title' => Str::limit($message->title, self::TITLE_LENGTH, '…'),
                'body' => Str::limit($message->text, self::TEXT_LENGTH, '…'),
                'url' => $url,
                'tag' => $tag,
                'lang' => $contact->locale->htmlLang(),
                'dir' => $contact->locale->direction(),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            [
                'topic' => $tag,
                'urgency' => match ($priority) {
                    Priority::Critical => 'high',
                    Priority::Normal => 'normal',
                    Priority::Low => 'low',
                },
                'TTL' => $priority === Priority::Critical ? 3600 : 86400,
            ],
        );

        $status = $report->getResponse()?->getStatusCode();

        if ($report->isSuccess()) {
            $device->update(['last_success_at' => now()]);

            return Outcome::sent();
        }

        if ($report->isSubscriptionExpired()) {
            $device->delete();

            return Outcome::failed(Reason::SubscriptionGone, $report->getReason());
        }

        // Even a broken connection can be tried again here, because of the tag.
        return $status === null || $status === 429 || $status >= 500
            ? Outcome::tryLater($report->getReason())
            : Outcome::failed(Reason::Refused, $report->getReason());
    }
}
