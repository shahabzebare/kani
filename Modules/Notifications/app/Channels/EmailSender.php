<?php

declare(strict_types=1);

namespace Modules\Notifications\Channels;

use Illuminate\Contracts\Mail\Factory;
use Illuminate\Support\Facades\URL;
use Modules\Notifications\Data\MessageData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Enums\ChannelRule;
use Modules\Notifications\Enums\Reason;
use Modules\Notifications\Mail\NotificationMail;
use Modules\Notifications\Models\Delivery;
use Modules\Notifications\Services\Catalogue;
use Modules\Notifications\Services\ChannelRules;
use Modules\Users\Data\UserContactData;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

final readonly class EmailSender implements Sender
{
    public function __construct(
        private Factory $mail,
        private Catalogue $catalogue,
        private ChannelRules $rules,
    ) {}

    public function send(Delivery $delivery, MessageData $message, UserContactData $contact): Outcome
    {
        return $this->deliver(new NotificationMail(
            // The same on every try, so that a mailbox can recognise a repeated message.
            messageId: "delivery-{$delivery->id}",
            locale: $contact->locale,
            written: $message,
            url: route('notifications.open', $delivery->notification_id),
            unsubscribeUrl: $this->unsubscribeUrl($delivery->notification->type_key, $contact->id),
        ), $contact);
    }

    public function deliver(NotificationMail $mail, UserContactData $contact): Outcome
    {
        if ($contact->email === null) {
            return Outcome::failed(Reason::NotConfigured, 'No confirmed address.');
        }

        try {
            $this->mail->mailer()->to($contact->email)->send($mail);
        } catch (TransportExceptionInterface $transportException) {
            return $this->explain($transportException);
        }

        return Outcome::sent();
    }

    private function explain(TransportExceptionInterface $exception): Outcome
    {
        $text = $exception->getMessage();

        // The mail server answered. From 500 on it means no, below that "not now".
        if ($exception instanceof UnexpectedResponseException && $exception->getCode() > 0) {
            return $exception->getCode() >= 500 ? Outcome::failed(Reason::Refused, $text) : Outcome::tryLater($text);
        }

        // Without a connection or a sign-in, nothing has left.
        return str_contains($text, 'could not be established') || str_contains($text, 'Failed to authenticate')
            ? Outcome::tryLater($text)
            : Outcome::failed(Reason::Unconfirmed, $text);
    }

    /**
     * Mail programs show it as a button. None for messages that the university requires.
     */
    private function unsubscribeUrl(string $typeKey, int $userId): ?string
    {
        $type = $this->catalogue->get($typeKey);

        return ($this->rules->of($typeKey)[Channel::Email->value] ?? null) === ChannelRule::Required
            ? null
            : URL::signedRoute('notifications.unsubscribe', ['user' => $userId, 'category' => $type->category->value]);
    }
}
