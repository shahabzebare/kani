<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Str;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;
use Modules\Notifications\Channels\EmailSender;
use Modules\Notifications\Channels\Outcome;
use Modules\Notifications\Channels\PushSender;
use Modules\Notifications\Channels\WhatsAppSender;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\DeliveryStatus;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Services\Catalogue;
use Modules\Notifications\Services\WhatsAppPace;
use Modules\Notifications\Services\WhatsAppStatus;
use Modules\Notifications\Services\WriteMessage;
use Modules\Users\Contracts\UserContacts;
use Modules\Users\Data\UserContactData;
use Throwable;

/**
 * Sends one message on one channel, if it still makes sense.
 *
 * A message is claimed in the database before it leaves. So however often its job runs, it leaves once, and a try is
 * only repeated when it is certain that the last one sent nothing.
 */
final readonly class SendDelivery
{
    /** Seconds until the next try, after the first, second and third. */
    private const array WAIT = [60, 300, 1800];

    public function __construct(
        private UserContacts $contacts,
        private CourseAccess $access,
        private Catalogue $catalogue,
        private WriteMessage $write,
        private EmailSender $email,
        private PushSender $push,
        private WhatsAppSender $whatsApp,
        private WhatsAppStatus $whatsAppStatus,
        private WhatsAppPace $pace,
        private FallBack $fallBack,
    ) {}

    /**
     * @param  int  $collapsed  how many waiting messages this push stands for
     */
    public function handle(int $deliveryId, int $collapsed = 1): void
    {
        $delivery = Delivery::query()->with('notification')->withStatus(DeliveryStatus::Pending)->find($deliveryId);

        if ($delivery === null) {
            return;
        }

        $contact = $this->contacts->findMany([$delivery->notification->user_id])[$delivery->notification->user_id] ?? null;
        $reason = $contact === null ? Reason::NoLongerRelevant : $this->whyNot($delivery, $contact);

        if ($contact === null || $reason instanceof Reason) {
            $this->finish($delivery, ['status' => DeliveryStatus::Skipped, 'reason' => $reason]);

            return;
        }

        if ($delivery->channel === Channel::WhatsApp) {
            $this->pace->waitForTurn();
        }

        if (Delivery::query()->claim($delivery->id)) {
            $this->record($delivery->refresh(), $this->send($delivery, $contact, $collapsed));
        }
    }

    private function whyNot(Delivery $delivery, UserContactData $contact): ?Reason
    {
        $notification = $delivery->notification;
        $userId = $notification->user_id;

        $applies = match (true) {
            $notification->content_item_id !== null => $this->access->item($notification->content_item_id, $userId) instanceof ItemAccessData,
            $notification->course_id !== null => $this->access->course($notification->course_id, $userId) instanceof CourseAccessData,
            default => true,
        };

        return match (true) {
            ! $applies, ! $this->catalogue->stillApplies($notification->type_key, $notification->subject_id, $userId) => Reason::NoLongerRelevant,
            // It had to wait, and the person has seen it in the app meanwhile.
            $delivery->scheduled_at !== null && $notification->read_at !== null && $notification->priority !== Priority::Critical => Reason::AlreadyRead,
            $delivery->channel === Channel::WhatsApp => $this->whyNotWhatsApp($contact),
            default => null,
        };
    }

    private function whyNotWhatsApp(UserContactData $contact): ?Reason
    {
        return match (true) {
            ! NotificationSettings::query()->of($contact->id)->wantsWhatsApp() => Reason::OptedOut,
            ! $this->whatsAppStatus->isAvailable() => Reason::ChannelUnavailable,
            $this->pace->isUsedUp($contact->id) => Reason::RateLimited,
            default => null,
        };
    }

    private function send(Delivery $delivery, UserContactData $contact, int $collapsed): Outcome
    {
        $sender = match ($delivery->channel) {
            Channel::Email => $this->email,
            Channel::Push => $this->push,
            Channel::WhatsApp => $this->whatsApp,
        };

        $message = $collapsed > 1
            ? new MessageData($this->write->text('notifications.collapsed', ['count' => (string) $collapsed], $contact->locale), '', null)
            : $this->write->of($delivery->notification, $contact->locale, $contact->timeZone);

        try {
            return $sender->send($delivery, $message, $contact);
        } catch (Throwable $throwable) {
            report($throwable);

            return Outcome::failed(Reason::Unconfirmed, $throwable->getMessage());
        }
    }

    private function record(Delivery $delivery, Outcome $outcome): void
    {
        $error = $outcome->error === null ? null : Str::limit($outcome->error, 990);

        if ($outcome->isSent) {
            $delivery->update(['status' => DeliveryStatus::Sent, 'reason' => $delivery->reason === Reason::Fallback ? Reason::Fallback : null, 'sent_at' => now(), 'provider_message_id' => $outcome->providerId, 'last_error' => null]);

            return;
        }

        $wait = self::WAIT[$delivery->attempts - 1] ?? null;

        if ($outcome->canRetry && $wait !== null) {
            $delivery->update(['status' => DeliveryStatus::Deferred, 'reason' => $outcome->reason, 'scheduled_at' => now()->addSeconds($wait), 'last_error' => $error]);

            return;
        }

        $this->finish($delivery, ['status' => DeliveryStatus::Failed, 'reason' => $outcome->reason, 'last_error' => $error]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function finish(Delivery $delivery, array $values): void
    {
        $delivery->update($values);

        if ($delivery->channel === Channel::WhatsApp) {
            $this->fallBack->handle($delivery->id);
        }
    }
}
